<?php
$conn = mysqli_connect("localhost","root","","sweet_db");

// DELETE
if(isset($_GET['delete']))
{
    $id = $_GET['delete'];
    mysqli_query($conn,"DELETE FROM category WHERE id='$id'");
    header("Location: categories.php");
}

// UPDATE
if(isset($_POST['update']))
{
    $id = $_POST['id'];
    $category_name = $_POST['category_name'];

    mysqli_query($conn,
    "UPDATE category SET category_name='$category_name'
     WHERE id='$id'");

    header("Location: categories.php");
}

// FETCH EDIT DATA
$editData = null;

if(isset($_GET['edit']))
{
    $id = $_GET['edit'];
    $result = mysqli_query($conn,
    "SELECT * FROM category WHERE id='$id'");
    $editData = mysqli_fetch_assoc($result);
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Category Management</title>

<style>
body{
    font-family:Arial,sans-serif;
    padding:20px;
}

table{
    width:100%;
    border-collapse:collapse;
}

table th,
table td{
    border:1px solid #ddd;
    padding:10px;
}

.btn-edit{
    background:orange;
    color:white;
    padding:8px 12px;
    text-decoration:none;
    border-radius:5px;
}

.btn-delete{
    background:red;
    color:white;
    padding:8px 12px;
    text-decoration:none;
    border-radius:5px;
}

button{
    background:#ff4f87;
    color:white;
    border:none;
    padding:10px 20px;
    border-radius:5px;
    cursor:pointer;
}
</style>
</head>
<body>

<h2>Category Management</h2>

<?php if($editData){ ?>

<h3>Edit Category</h3>

<form method="POST">
    <input type="hidden"
           name="id"
           value="<?php echo $editData['id']; ?>">

    <input type="text"
           name="category_name"
           value="<?php echo $editData['category_name']; ?>"
           required>

    <button type="submit" name="update">
        Update Category
    </button>
</form>

<hr>

<?php } ?>

<div class="table-responsive">
<table>
    <tr>
        <th>Sr</th>
        <th>Category Name</th>
        <th>Action</th>
    </tr>

<?php
$sr = 1;

$result = mysqli_query($conn,
"SELECT * FROM category ORDER BY id DESC");

while($row = mysqli_fetch_assoc($result))
{
?>
<tr>

<td><?php echo $sr++; ?></td>

<td>
    <?php echo $row['category_name']; ?>
</td>

<td>

<a class="btn-edit"
href="?edit=<?php echo $row['id']; ?>">
Edit
</a>

<a class="btn-delete"
href="?delete=<?php echo $row['id']; ?>"
onclick="return confirm('Are you sure?')">
Delete
</a>

</td>

</tr>

<?php } ?>

</table>
</div>

</body>
</html>
