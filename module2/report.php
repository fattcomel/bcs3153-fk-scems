<?php include 'db.php'; ?>

<link rel="stylesheet" href="style.css">

<div class="container">

<h2>Club Reports</h2>

<a href="club.php">← Back to Club List</a>

<table border="1">
<tr>
    <th>Club Name</th>
    <th>Total Members</th>
</tr>

<?php
$result = $conn->query("
SELECT clubs.name, COUNT(committee.id) AS total 
FROM clubs 
LEFT JOIN committee ON clubs.id = committee.club_id
GROUP BY clubs.id
");

if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
?>
<tr>
    <td><?= $row['name'] ?></td>
    <td><?= $row['total'] ?></td>
</tr>
<?php
    }
} else {
    echo "<tr><td colspan='2'>No data found</td></tr>";
}
?>

</table>

</div>