<h2>User List</h2>

<?php
$user_id   = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// ================= SEARCH + FILTER + EXPORT + RECYCLE BIN ==================
if ($user_role == 1) {
    echo '
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
        <div>
            <input type="text" id="searchInput" placeholder="Search by name or email..." style="padding:5px;">
            <select id="roleFilter" style="padding:5px;">
                <option value="">All Roles</option>
                <option value="user">User</option>
                <option value="admin">Admin</option>
            </select>
            <button id="searchBtn" style="padding:5px 10px;">Search</button>
        </div>
        <div>
            <button id="exportBtn">Export to CSV</button>
            <button id="recycleBinBtn" style="margin-left:8px;">Recycle Bin</button>
        </div>
    </div>';
}
?>

<!-- ✅ added wrapper so search reloads only the table -->
<div id="userTableContainer">
<?php
// Admin sees all, user sees only self
$sql = ($user_role == 1)
    ? "SELECT * FROM users WHERE STATUS = 1 ORDER BY ID DESC"
    : "SELECT * FROM users WHERE ID = $user_id AND STATUS = 1";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<table>";
    echo "<tr>
            <th>S.No</th>
            <th>Name</th>
            <th>Email</th>
            <th>Photo</th>
            <th>Role</th>
            <th>Action</th>
        </tr>";

    $serial = 1; // counter for serial number

    while ($row = $result->fetch_assoc()) {
        $photoPath = $row['photo'] ? "uploads/" . $row['photo'] : "assets/img/default.png";
        $roleLabel = $row['role'] == 1 ? "Admin" : "User";

        echo "<tr>";
        echo "<td>" . $serial++ . "</td>";
        echo "<td>{$row['NAME']}</td>";
        echo "<td>{$row['EMAIL']}</td>";
        echo "<td><img src='$photoPath' width='50' height='50'></td>";
        echo "<td>$roleLabel</td>";

        // === Actions ===
        echo "<td>";
        echo "<a href='index.php?page=edit_user&ID={$row['ID']}'>Edit</a>";
        if ($user_role == 1) {
            echo " | <button class='deleteBtn' data-id='{$row['ID']}'>Delete</button>";
        }
        echo "</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>No users found.</p>";
}
?>
</div>
