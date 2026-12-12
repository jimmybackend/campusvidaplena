<?php
declare(strict_types=1);

namespace Campus\Tutor;

/** Proyección de lectura por versión. No modifica el documento ni crea entregas. */
final class Outline
{
    public static function build(array $pages): array
    {
        $units = $links = $issues = [];
        $paged = false;
        foreach ($pages as $page) {
            $number = (int)$page['page_no'];
            $text = trim($page['original_text']);
            if (!preg_match('~^SUBCOMPETENCIA\h+(\d+)\h*(.*)$~imu', strtok($text, "\r\n") ?: '', $m)) continue;
            $u = (int)$m[1];
            if ($u < 1 || $u > 4) continue;
            $header = $m[2];
            if ($header === '') {
                $units[$u] ??= ['cover'=>$number,'activities'=>[],'readings'=>[],'mandatory'=>[]];
                continue;
            }
            if (!isset($units[$u])) continue;
            if (preg_match('/^·\h*ACTIVIDAD\h+(\d+)\b/iu', $header, $a)) {
                $paged = true;
                $id = (int)$a[1];
                $activity = &$units[$u]['activities'][$id];
                $activity ??= ['number'=>$id,'role'=>'activity','pages'=>[],'readings'=>[]];
                $activity['pages'][] = $number;
                if (preg_match('/\bPRELIMINAR\b/iu',$header)) $activity['role'] = 'diagnostic';
                if (preg_match('/^\h*(?:Preguntas de la )?Autoevaluación\h+\d+\h*$/imu',$text)) {
                    $activity['role'] = 'assessment';
                }
                unset($activity);
                // Resolver referencias hacia adelante solo dentro de esta subcompetencia.
                preg_match_all('/\btema\s+(\d+)\s*\(pp?\.\s*(\d+)(?:\s*[-–]\s*(\d+))?\)/iu',
                    $text, $refs, PREG_SET_ORDER);
                foreach ($refs as $r) {
                    $links[] = [$u,$id,(int)$r[1],$number,(int)$r[2],(int)($r[3] ?? $r[2])];
                }
                continue;
            }
            if (!preg_match('/^·\h*LECTURA\b/iu',$header)) continue;
            $lines = preg_split('/\R/u',$text);
            $topic = null;
            foreach ($lines as $i=>$line) {
                if (!$i || trim($line)==='') continue;
                if (preg_match('/^(\d+)\.\h+(.+)$/u',trim($line),$title)) $topic = (int)$title[1];
                break;
            }
            if (!$topic) {
                $units[$u]['reading_guides'][] = $number;
                continue;
            }
            $paged = true;
            $reading = &$units[$u]['readings'][$topic];
            $reading ??= ['topic'=>$topic,'heading'=>$title[2],'pages'=>[],'sections'=>[]];
            $reading['pages'][] = $number;
            foreach ($lines as $i=>$line) {
                if (preg_match('/^([A-Z]|\d+(?:\.\d+)+)\.\h+(.+)$/u',trim($line),$sub)) {
                    $reading['sections'][] = ['key'=>$sub[1],'page'=>$number,'line'=>$i+1,'heading'=>$sub[2]];
                }
            }
            unset($reading);
            if (preg_match('/\bPARA LA ACTIVIDAD\h+(\d+)\b/iu',$header,$a)) {
                $links[] = [$u,(int)$a[1],$topic,$number,null,null];
            } elseif (preg_match('/\bOBLIGATORIA\b/iu',$header)) {
                $units[$u]['mandatory'][$topic] = true;
            }
        }
        if (!$paged) return ['units'=>[], 'issues'=>[]];
        foreach ($links as [$u,$id,$topic,$page,$from,$to]) {
            $range = $units[$u]['readings'][$topic]['pages'] ?? [];
            if (!$range || !isset($units[$u]['activities'][$id])) {
                $issues[] = "unresolved:$u:$id:$topic:$page";
                continue;
            }
            if ($from !== null && ($from !== min($range) || $to !== max($range)
                || count($range) !== $to-$from+1)) {
                $issues[] = "range:$u:$id:$topic:$page";
                continue;
            }
            $units[$u]['activities'][$id]['readings'][$topic][$page] = true;
        }
        foreach ($units as &$unit) {
            $unit['mandatory'] = array_keys($unit['mandatory']);
            foreach ($unit['activities'] as &$activity) {
                foreach ($activity['readings'] as &$origins) $origins = array_keys($origins);
                unset($origins);
            }
            unset($activity);
        }
        unset($unit);
        return ['units'=>$units,'issues'=>array_values(array_unique($issues))];
    }
}
