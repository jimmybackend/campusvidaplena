<?php
declare(strict_types=1);

namespace Campus\Tutor;

/** Secuencia de referencias. Texto y orden provienen de las fuentes, nunca de títulos generados. */
final class Program
{
    public static function build(iterable $pages): array
    {
        $units = $issues = $intro = $closing = [];
        $unit = $step = $order = 0;
        $last = null;
        foreach ($pages as [$digest,$page,$lines,$marks]) {
            $end = count($lines);
            foreach ($marks as $mark) {
                $type = $mark['tipo'];
                $line = $mark['linea'];
                $ref = ['source'=>$digest,'page'=>$page,'line'=>$line,'kind'=>$type];
                if ($type === 'evidencia' || $closing) {
                    $closing[] = $ref;
                    if (in_array($type,['unidad','subcompetencia','tema_principal','actividad'],true)) {
                        $issues[] = 'content_after_closure';
                    }
                    continue;
                }
                if (in_array($type,['unidad','subcompetencia'],true)) {
                    $unit++;
                    $step = 0;
                    $units[$unit] = ['start'=>$ref,'steps'=>[],'materials'=>[]];
                    continue;
                }
                if (in_array($type,['tema_principal','actividad','preliminar','integradora','producto','autoevaluacion'],true)) {
                    if (!$unit) {
                        $issues[] = 'step_without_unit';
                        $intro[] = $ref;
                        continue;
                    }
                    $step++;
                    $units[$unit]['steps'][$step] = ['order'=>++$order,'start'=>$ref,'materials'=>[],'questions'=>[]];
                    continue;
                }
                if (!$unit) {
                    $intro[] = $ref;
                } elseif (!$step) {
                    $units[$unit]['materials'][] = $ref;
                } else {
                    $slot = $type === 'pregunta' ? 'questions' : 'materials';
                    $units[$unit]['steps'][$step][$slot][] = $ref;
                }
            }
            $last = ['source'=>$digest,'page'=>$page,'line'=>$end];
        }
        if (!$unit) $issues[] = 'missing:unit';
        if ($unit>4) $issues[] = 'unit_limit';
        foreach ($units as $number=>$group) {
            if (!$group['steps']) $issues[] = "missing:$number:activity";
        }
        return ['status'=>'review','intro'=>$intro,'units'=>$units,'closing'=>$closing,'last'=>$last,'issues'=>array_values(array_unique($issues))];
    }
}
