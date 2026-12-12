"""Prueba local de PDF mixto. Requiere Pillow, DejaVu Sans y modelo spa."""
import hashlib
import io
import json
import subprocess
import sys

from PIL import Image, ImageDraw, ImageFont
from reportlab.lib.utils import ImageReader
from reportlab.pdfgen.canvas import Canvas

stream = io.BytesIO()
doc = Canvas(stream, invariant=1)
doc.drawString(50, 760, 'Tema 1. Lectura')
doc.showPage()
image = Image.new('RGB', (1500, 220), 'white')
font = ImageFont.truetype('DejaVuSans.ttf', 68)
sentence = 'Métodos de Estudio Bíblico'
ImageDraw.Draw(image).text((60, 50), sentence, font=font, fill='black')
doc.drawImage(ImageReader(image), 35, 600, width=525, height=77)
doc.showPage()
doc.save()
pdf = stream.getvalue()


def extract(*args):
    raw = subprocess.check_output([sys.executable, 'scripts/tutor-extract.py', *args], input=pdf)
    result = json.loads(raw)
    assert result['sha256'] == hashlib.sha256(pdf).hexdigest()
    return result['pages']


before = extract()
after = extract('--ocr')
assert len(before) == len(after) == 2
assert before[0] == after[0] and after[0]['method'] == 'text'
assert not before[1]['text'].strip()
assert after[1]['method'] == 'ocr' and after[1]['text'].strip() == sentence
print('OK OCR selectivo con tildes y SHA-256 intacto')
