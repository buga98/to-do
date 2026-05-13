<style>
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
th, td {
    border: 1px solid #444;
    padding: 6px;
}
th {
    background: #eee;
}
h2 {
    text-align: center;
}
</style>

<h2>Izvještaj – Godišnji odmori</h2>

<table>
<thead>
<tr>
    <th>Radnik</th>
    <th>Od</th>
    <th>Do</th>
    <th>Status</th>
    <th>Razlog</th>
</tr>
</thead>

<tbody>
<?php foreach ($ods as $o): ?>
<tr>
    <td>
        <?php
            $u = User::findBySifra((int)$o['sifrakor']);
            echo $u ? $u['IME']." ".$u['PREZIME'] : "N/A";
        ?>
    </td>

    <td><?= $o['datum_od'] ?></td>
    <td><?= $o['datum_do'] ?></td>
    <td><?= $o['status'] ?></td>
    <td><?= htmlspecialchars($o['razlog']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
