<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ob_start();
?>

<h1>Flächenauswertung</h1>

<form method="GET" action="/analysis">

    <p>
        <label for="fieldId">Weide</label><br>

        <select id="fieldId" name="fieldId" required>
            <option value="">Bitte auswählen</option>

            <?php foreach ($fields as $field): ?>
                <option
                    value="<?= (int) $field->id ?>"
                    <?= (int) $fieldId === $field->id ? 'selected' : '' ?>
                >
                    <?= e($field->number) ?> <?= e($field->description) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </p>

    <p>
        <label for="startDate">Von</label><br>
        <input
            type="date"
            id="startDate"
            name="startDate"
            value="<?= e($startDate) ?>"
        >
    </p>

    <p>
        <label for="endDate">Bis</label><br>
        <input
            type="date"
            id="endDate"
            name="endDate"
            value="<?= e($endDate) ?>"
        >
    </p>

    <p>
        <button type="submit">Auswerten</button>
    </p>

</form>

<?php if ($fieldId !== false && $fieldId !== null && $fieldId > 0): ?>

    <h2>Ergebnis</h2>

    <?php if (count($periods) === 0): ?>

        <p>Für den gewählten Zeitraum liegen keine Beweidungsdaten vor.</p>

    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Von</th>
                    <th>Bis</th>
                    <th>Tage</th>
                    <th>Anzahl Tiere</th>
                    <th>GV</th>
                    <th>GV-Tage</th>
                    <th>Zusammensetzung</th>
                    <th>Tiere</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($periods as $period): ?>
                    <tr>
                        <td><?= e(date('d.m.Y', strtotime($period->startDate))) ?></td>
                        <td><?= e(date('d.m.Y', strtotime($period->endDate))) ?></td>
                        <td><?= (int) $period->duration ?></td>
                        <td><?= (int) $period->unitCount ?></td>
                        <td><?= number_format($period->sumGv, 1, ',', '.') ?></td>
                        <td><?= number_format($period->gvDays, 1, ',', '.') ?></td>
                        <td><?= e($period->detailUnitCount) ?></td>
                        <td><?= e(implode(', ', $period->unitTags)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>

<?php endif; ?>

<?php
$content = ob_get_clean();
$pageTitle = 'Flächenauswertung';

require __DIR__ . '/../Layouts/main.php';