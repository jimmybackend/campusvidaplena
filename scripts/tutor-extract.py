"""Worker offline. Entrada PDF por stdin, salida JSON privada por stdout."""
import hashlib
import json
import os
import re
import resource
import subprocess
import sys
import tempfile
import time

LIMIT = 24 * 1024 * 1024


def limits():
    resource.setrlimit(resource.RLIMIT_CPU, (15, 15))
    resource.setrlimit(resource.RLIMIT_AS, (768 << 20, 768 << 20))
    resource.setrlimit(resource.RLIMIT_FSIZE, (LIMIT, LIMIT))


def run(*args, data=None):
    with tempfile.TemporaryFile() as out:
        subprocess.run(args, input=data, stdout=out, stderr=subprocess.DEVNULL,
                       check=True, timeout=25, preexec_fn=limits,
                       env={'PATH': '/usr/bin:/bin', 'LC_ALL': 'C', 'OMP_THREAD_LIMIT': '1'})
        out.seek(0)
        return out.read(LIMIT)


def extract(pdf, ocr=False):
    if not pdf.startswith(b'%PDF-') or len(pdf) > LIMIT:
        raise ValueError()
    deadline = time.monotonic() + 240
    with tempfile.TemporaryDirectory() as work:
        path = os.path.join(work, 'source.pdf')
        with open(path, 'xb') as f:
            f.write(pdf)
        info = run('/usr/bin/pdfinfo', path)
        match = re.search(rb'^Pages:\s+(\d+)', info, re.M)
        if not match or not 1 <= int(match[1]) <= 400:
            raise ValueError()
        pages = []
        total = 0
        for n in range(1, int(match[1]) + 1):
            if time.monotonic() > deadline:
                raise TimeoutError()
            span = ('-f', str(n), '-l', str(n))
            text = run('/usr/bin/pdftotext', *span, '-layout', '-nopgbrk',
                       '-enc', 'UTF-8', path, '-').decode()
            method = 'text'
            if not text.strip() and ocr:
                png = run('/usr/bin/pdftoppm', *span, '-singlefile', '-scale-to',
                          '2000', '-png', path)
                model_dir = os.environ.get('TUTOR_TESSDATA')
                options = ('--tessdata-dir', model_dir) if model_dir else ()
                text = run('/usr/bin/tesseract', 'stdin', 'stdout', *options, '-l', 'spa',
                           data=png).decode()
                method = 'ocr'
            total += len(text.encode())
            if total > 12 << 20 or len(text.encode()) > 256 << 10:
                raise ValueError()
            pages.append(dict(number=n, text=text, method=method))
        return dict(sha256=hashlib.sha256(pdf).hexdigest(), pages=pages)


if __name__ == '__main__':
    try:
        result = extract(sys.stdin.buffer.read(LIMIT + 1), sys.argv[1:] == ['--ocr'])
        print(json.dumps(result, ensure_ascii=False))
    except (OSError, ValueError, subprocess.SubprocessError, TimeoutError):
        sys.exit('Extracción incompleta o PDF inválido')
