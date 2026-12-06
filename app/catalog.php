<?php
declare(strict_types=1);

function campusCatalogActions(string $url, string $anchor, string $view, string $idField, int $id, string $name, bool $canDelete): void
{
    ?>
    <div class="campus-catalog-actions">
      <a data-catalog-link href="<?= campusEscape($url . '&id=' . $id . '#' . $anchor) ?>"
         aria-label="Editar <?= campusEscape($name) ?>">Editar</a>
      <?php if ($canDelete) { ?>
        <details>
          <summary>Eliminar</summary>
          <form method="post" action="<?= campusEscape('campus.php?vista=' . $view) ?>" class="campus-catalog-delete"
                data-id-field="<?= campusEscape($idField) ?>">
            <?php campusCsrfField(); ?>
            <input type="hidden" name="<?= campusEscape($idField) ?>" value="<?= $id ?>">
            <input type="hidden" name="catalog_action" value="delete">
            <p>Se dará de baja «<?= campusEscape($name) ?>». Sus vínculos se conservarán.</p>
            <label for="eliminar-<?= $id ?>">Escribe <strong>ELIMINAR</strong> para confirmar</label>
            <input id="eliminar-<?= $id ?>" name="confirmation" maxlength="8" autocomplete="off" required>
            <button type="submit">Confirmar eliminación</button>
          </form>
        </details>
      <?php } ?>
    </div>
    <?php
}

function campusDeactivateCatalogRecord(string $section, ?int $id, string $confirmation): void
{
    if ($id === null || strtoupper(trim($confirmation)) !== 'ELIMINAR') {
        throw new CampusError('Escribe ELIMINAR para confirmar la baja.');
    }
    if ($section === 'escuelas' && $id === campusSchool()) {
        throw new CampusError('La escuela del registro público debe permanecer activa.', 409);
    }
    [$table, $column] = match ($section) {
        'escuelas' => ['Schools', 'school_status'],
        'carreras' => ['Programs', 'program_status'],
        'ciclos' => ['Cycles', 'cycle_status'],
        'salones' => ['Classrooms', 'status'],
        'programas' => ['ProgramsOfStudy', 'status'],
        'academias' => ['Academies', 'status'],
        'materias' => ['CourseSubjects', 'status'],
        'biblioteca' => ['LinksLibrary', 'status'],
    };
    $eligible = $section === 'biblioteca' ? "('Activo', 'Pendiente')" : "('Activo')";
    $count = campusQuery("UPDATE $table SET $column = 'Inactivo' WHERE id = ? AND $column IN $eligible", [$id])->rowCount();
    if ($count !== 1) {
        throw new CampusError('El registro ya está inactivo o dejó de estar disponible.', 409);
    }
}
