<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (empty($arResult['CARS'])) {
    echo '<p>Свободных автомобилей нет.</p>';
    return;
}
?>

<table border="1" cellpadding="8">
    <thead>
    <tr>
        <th>Автомобиль</th>
        <th>Модель</th>
        <th>Водитель</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($arResult['CARS'] as $car): ?>
        <tr>
            <td><?= htmlspecialchars($car['NAME']) ?></td>
            <td><?= htmlspecialchars($car['MODEL']) ?></td>
            <td><?= htmlspecialchars($car['DRIVER']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>