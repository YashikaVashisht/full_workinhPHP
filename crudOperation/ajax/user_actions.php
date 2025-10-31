<?php
include '../includes/db.php';
include '../includes/functions.php';
include '../includes/excel_reader.php';


error_reporting(E_ALL);
ini_set('display_errors', 1);


header('Content-Type: application/json');
$action = $_POST['action'] ?? '';

// ****************** INSERT USER ******************
if ($action == 'insert') {
    $NAME = sanitize($conn, $_POST['NAME'] ?? '');
    $EMAIL = sanitize($conn, $_POST['EMAIL'] ?? '');
    $PASSWORD = sanitize($conn, $_POST['PASSWORD'] ?? '');
    $ROLE = intval($_POST['ROLE'] ?? 0);

    if (empty($PASSWORD)) sendResponse("error", "Password is required!");

    // hashing of password
    $hashedPassword = password_hash($PASSWORD, PASSWORD_DEFAULT);

    // Individual backend field validation
    if (empty($NAME)) sendResponse("error", "Name field is empty!");
    if (empty($EMAIL)) sendResponse("error", "Email field is empty!");
    // if (empty($_FILES['photo']['name'])) sendResponse("error", "Photo is missing!");

    // Backend valid email validation (cannot be bypassed)
    if (!filter_var($EMAIL, FILTER_VALIDATE_EMAIL)) { // use rajx
        sendResponse("error", "Invalid email format!");
    }

    // Handle optional image upload
    $photoFinal = "";
    if (!empty($_FILES['photo']['name'])) {
        $photo = $_FILES['photo'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];

        if (!in_array($photo['type'], $allowedTypes))
            sendResponse("error", "Only JPG, JPEG, and PNG formats are allowed!");
        if ($photo['size'] > 2 * 1024 * 1024)
            sendResponse("error", "Image must be 2MB or smaller!");

        $photoName = time() . "_" . basename($photo['name']);
        $target = "../uploads/" . $photoName;

        if (!move_uploaded_file($photo['tmp_name'], $target))
            sendResponse("error", "Failed to upload image!");

        $photoFinal = $photoName; 
    }
    
    // Insert into database
    $query = "INSERT INTO users (NAME, EMAIL, password, role, photo) VALUES ('$NAME', '$EMAIL', '$hashedPassword', '$ROLE', '$photoFinal')";
    if ($conn->query($query)) {
        sendResponse("success", "User added successfully!");
    } else {
        sendResponse("error", "Database error: " . $conn->error);
    }
}

// ****************** DELETE USER ******************
if ($action == 'delete') {
    $ID = intval($_POST['id'] ?? 0);
    if ($ID <= 0) sendResponse("error", "Invalid user ID!");

    // Delete photo from folder
    $res = $conn->query("SELECT photo FROM users WHERE ID=$ID");
    if ($res->num_rows > 0) {
        $photo = $res->fetch_assoc()['photo'];
        $path = "../uploads/" . $photo;
        if ($photo && file_exists($path)) unlink($path);
    }
    
    // Deactivating thre user  from database
   $query = "UPDATE users SET STATUS = 0 WHERE ID = $ID";
    if ($conn->query($query)) {
        sendResponse("success", "User Deleted successfully!");
    }else {
        sendResponse("error", "Delete failed: " . $conn->error);
    }
}

// ****************** UPDATE USER ******************
if ($action == 'update') {
    session_start();
    $userRole = $_SESSION['user_role'];
    $userId   = $_SESSION['user_id'];

    $ID = intval($_POST['ID'] ?? 0);
    $NAME = sanitize($conn, $_POST['NAME'] ?? '');
    $EMAIL = sanitize($conn, $_POST['EMAIL'] ?? '');

    if ($ID <= 0) sendResponse("error", "Invalid user ID!");
    if (empty($NAME)) sendResponse("error", "Name field is empty!");

    // Restrict: Normal user can only edit themselves
    if ($userRole == 0 && $userId != $ID) {
        sendResponse("error", "Access denied! You can only edit your own profile.");
    }

    // Build update query dynamically
    $updateFields = "NAME='$NAME'";

    // Only admin can update email
    // Even if someone sends a fake POST request using Postman or JS console,
    // the backend will ignore the email field for normal users and reject unauthorized access.

    if ($userRole == 1) {
        if (empty($EMAIL)) sendResponse("error", "Email cannot be empty!");
        if (!filter_var($EMAIL, FILTER_VALIDATE_EMAIL)) sendResponse("error", "Invalid email format!");
        $updateFields .= ", EMAIL='$EMAIL'";
    }

    // Handle optional image upload
    $photoUpdate = "";
    if (!empty($_FILES['photo']['name'])) {
        $photo = $_FILES['photo'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];

        if (!in_array($photo['type'], $allowedTypes))
            sendResponse("error", "Only JPG, JPEG, and PNG formats are allowed!");
        if ($photo['size'] > 2 * 1024 * 1024)
            sendResponse("error", "Image must be 2MB or smaller!");

        $photoName = time() . "_" . basename($photo['name']);
        $target = "../uploads/" . $photoName;

        if (!move_uploaded_file($photo['tmp_name'], $target))
            sendResponse("error", "Failed to upload image!");

        // $photoFinal = $photoName; 
        $photoUpdate = ", photo='$photoName'";
    }

    // Handle optional password update
    $passwordUpdate = "";
    if (!empty($_POST['password'])) {
        $newPass = password_hash(sanitize($conn, $_POST['password']), PASSWORD_DEFAULT);
        $passwordUpdate = ", password='$newPass'";
    }

    // Only admin can update role (from edit form)
    if ($userRole == 1 && isset($_POST['ROLE'])) {
        $newRole = intval($_POST['ROLE']);
        $updateFields .= ", role=$newRole";
    }

    // Combine all updates
    $query = "UPDATE users SET $updateFields $photoUpdate $passwordUpdate WHERE ID=$ID";

    if ($conn->query($query)) {
        sendResponse("success", "User updated successfully!");
    } else {
        sendResponse("error", "Update failed: " . $conn->error);
    }
}

// ****************** USER LOGIN *******************
if ($action == 'login') {
    $email = sanitize($conn, $_POST['email'] ?? '');
    $password = sanitize($conn, $_POST['password'] ?? '');

    // field validation
    if (empty($email) || empty($password)) {
        sendResponse("error", "Please fill in all fields!");
    }

    // ✅ Fetch user regardless of status
    $query = $conn->query("SELECT * FROM users WHERE EMAIL='$email'");
    if ($query->num_rows === 0) {
        sendResponse("error", "Email not found!");
    }

    $user = $query->fetch_assoc();

    // 🚫 Check if user is deactivated
    if ($user['STATUS'] == 0) {
        sendResponse("error", "Your account is deactivated. Please contact admin.");
    }

    // ✅ Only check password if account is active
    if (password_verify($password, $user['password'])) {
        session_start();
        $_SESSION['user_id'] = $user['ID'];
        $_SESSION['user_name'] = $user['NAME'];
        $_SESSION['user_role'] = $user['role'];

        sendResponse("success", "Login successful!");
    } else {
        sendResponse("error", "Incorrect password!");
    }
}

// ****************** USER REGISTRATION ******************
if ($action == 'register') {
    $NAME = sanitize($conn, $_POST['NAME'] ?? '');
    $EMAIL = sanitize($conn, $_POST['EMAIL'] ?? '');
    $PASSWORD = sanitize($conn, $_POST['PASSWORD'] ?? '');
    $ROLE = 0; // default role = User

    //field valaidation
    if (empty($NAME) || empty($EMAIL) || empty($PASSWORD))
        sendResponse("error", "All fields are required!");

    if (!filter_var($EMAIL, FILTER_VALIDATE_EMAIL))
        sendResponse("error", "Invalid email format!");

    if (empty($_FILES['photo']['name']))
        sendResponse("error", "Photo is required!");

    $photo = $_FILES['photo'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];


    // image valaidation
    if (!in_array($photo['type'], $allowedTypes))
        sendResponse("error", "Only JPG, JPEG, and PNG formats are allowed!");
    if ($photo['size'] > 2 * 1024 * 1024)
        sendResponse("error", "Image must be 2MB or smaller!");

    $photoName = time() . "_" . basename($photo['name']);
    $target = "../uploads/" . $photoName;
    if (!move_uploaded_file($photo['tmp_name'], $target))
        sendResponse("error", "Failed to upload image!");

    // check if email already exists

    //Prevents duplicate accounts with the same email.
    $check = $conn->query("SELECT * FROM users WHERE EMAIL='$EMAIL'");
    if ($check->num_rows > 0)
        sendResponse("error", "Email already registered!");

    // encryption
    $hashedPassword = password_hash($PASSWORD, PASSWORD_DEFAULT);
    //insert in table
    $query = "INSERT INTO users (NAME, EMAIL, password, role, photo)
              VALUES ('$NAME', '$EMAIL', '$hashedPassword', $ROLE, '$photoName')";

    if ($conn->query($query)) {
        sendResponse("success", "Account created successfully! Please login.");
    } else {
        sendResponse("error", "Registration failed: " . $conn->error);
    }
}


// ****************** BULK USER UPLOAD ******************
if ($action == 'bulk_upload') {
    // session_start();
    // if (!isset($_SESSION['role']) || $_SESSION['role'] != 1) {
    //     sendResponse("error", "Unauthorized! Only admin can upload.");
    // }



    // 1: Check if a file was uploaded
    if (empty($_FILES['file']['name']))
        sendResponse("error", "Please select a file!");

    // 2: Extract file information
    $file = $_FILES['file'];
    $allowed = ['application/vnd.ms-excel', 'text/csv', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
    
     // Extract file extension (csv / xlsx)
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);

    if (!in_array($file['type'], $allowed) && !in_array($ext, ['csv', 'xlsx']))
        sendResponse("error", "Invalid file type! Only Excel or CSV allowed.");


    //4: Move file to uploads folder for processing
    $target = "../uploads/bulk_files/" . time() . "_" . basename($file['name']);
    if (!move_uploaded_file($file['tmp_name'], $target))
        sendResponse("error", "Failed to upload file!");


    //5: Initialize an array to hold file data
    $rows = [];

    if ($ext === "csv") {
        // Read CSV line by line
        if (($handle = fopen($target, "r")) !== false) {
            while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                $rows[] = $data; //each line becomes an array
            }
            fclose($handle);
        }
    } else {
        // Read Excel using PhpSpreadsheet (if available)
        require_once "../includes/excel_reader.php"; // custom lightweight reader we'll add below
        $rows = readExcelFile($target);
    }

    // Remove header if present
    if (isset($rows[0]) && str_contains(strtolower(implode(',', $rows[0])), 'name'))
        array_shift($rows);

    if (empty($rows))
        sendResponse("error", "File is empty or invalid format!");

    $invalidFound = false;
    $validUsers = [];

    foreach ($rows as $row) {
         // Each row should have: Name | Email | Password | Photo (optional)
        $NAME = trim($row[0] ?? '');
        $EMAIL = trim($row[1] ?? '');
        $PASSWORD = trim($row[2] ?? '');
        $PHOTO = trim($row[3] ?? ''); // optional

        if (empty($NAME) || empty($EMAIL) || empty($PASSWORD)) {
            $invalidFound = true;
            break;
        }

        // Save validated user into array
        $validUsers[] = [
            'NAME' => $NAME,
            'EMAIL' => $EMAIL,
            'PASSWORD' => password_hash($PASSWORD, PASSWORD_DEFAULT),
            'PHOTO' => $PHOTO,
            'ROLE' => 0
        ];
    }

    if ($invalidFound)
        sendResponse("error", "Some rows have empty fields! Please check the Excel/CSV file.");

    // Insert all valid users
    $successCount = 0;
    foreach ($validUsers as $u) {
        $NAME = $u['NAME'];
        $EMAIL = $u['EMAIL'];
        $PASSWORD = $u['PASSWORD'];
        $PHOTO = $u['PHOTO'];
        $ROLE = 0;

        $check = $conn->query("SELECT * FROM users WHERE EMAIL='$EMAIL'");
        if ($check->num_rows == 0) {
            $stmt = $conn->prepare("INSERT INTO users (NAME, EMAIL, password, role, photo) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssis", $NAME, $EMAIL, $PASSWORD, $ROLE, $PHOTO);
            if ($stmt->execute()) $successCount++;
        }
    }

    sendResponse("success", "$successCount users uploaded successfully!");
}

// ****************** EXPORT USERS ******************
    if ($action == 'export_users') {
         //  Start session to access logged-in user's role
        session_start();
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 1) {
            sendResponse("error", "Access denied! Only admin can export users.");
        }

        // Fetch all ACTIVE users
        $sql = "SELECT * FROM users WHERE STATUS = 1 ORDER BY ID DESC";
        $result = $conn->query($sql);

        if (!$result || $result->num_rows === 0) {
            sendResponse("error", "No active users found to export.");
        }

        // Build CSV content in memory
        $csv = "S.No,Name,Email,Role,Status\n";
        $serial = 1;
        while ($row = $result->fetch_assoc()) {
            //showing staus according to the property we set
            $role = $row['role'] == 1 ? 'Admin' : 'User';
            $status = $row['STATUS'] == 1 ? 'Active' : 'Inactive';

             // Append each user as a new line in CSV
            $csv .= "$serial,{$row['NAME']},{$row['EMAIL']},$role,$status\n";
            $serial++;
        }

        // Send CSV as downloadable file
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="users_export.csv"');
        echo $csv;
        exit;
    }


    // ****************** GET RECYCLE BIN USERS ******************
    if ($action == 'get_recycle_bin') {
        session_start();
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 1) {
            sendResponse("error", "Access denied! Only admin can view recycle bin.");
        }

        // Fetch all inactive  users
        $sql = "SELECT ID, NAME, EMAIL, role, photo FROM users WHERE STATUS = 0 ORDER BY ID DESC";
        $result = $conn->query($sql);

        if (!$result || $result->num_rows === 0) {
            sendResponse("error", "No deactivated users found.");
        }

        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }

         // Return list of users in JSON format
        echo json_encode([
            "status" => "success",
            "users" => $users
        ]);
        exit;
    }


    // ****************** ACTIVATE USER ******************
    if ($action == 'activate_user') {
        $ID = intval($_POST['id'] ?? 0);
        if ($ID <= 0) sendResponse("error", "Invalid user ID!");

        $query = "UPDATE users SET STATUS = 1 WHERE ID = $ID"; // reactivate the user
        if ($conn->query($query)) {
            sendResponse("success", "User reactivated successfully!");
        } else {
            sendResponse("error", "Activation failed: " . $conn->error);
        }
    }

    // ****************** SEARCH + FILTER USERS ******************
    if ($action == 'search_users') {
        session_start();
        $user_role = $_SESSION['user_role'] ?? 0;
        $user_id   = $_SESSION['user_id'] ?? 0;

        $search = sanitize($conn, $_POST['search'] ?? '');
        $role   = sanitize($conn, $_POST['role'] ?? '');

        // Build base query
        if ($user_role == 1) {
            $sql = "SELECT * FROM users WHERE STATUS = 1";
        } else {
            $sql = "SELECT * FROM users WHERE ID = $user_id AND STATUS = 1";
        }

        // Add search and filter conditions dynamically
        if (!empty($search)) {
            $sql .= " AND (NAME LIKE '%$search%' OR EMAIL LIKE '%$search%')";
        }
        if (!empty($role)) {
            $roleVal = ($role == 'admin') ? 1 : 0;
            $sql .= " AND role = $roleVal";
        }

        $sql .= " ORDER BY ID DESC";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            $serial = 1;
            echo "<table>";
            echo "<tr>
                    <th>S.No</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Photo</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>";

            while ($row = $result->fetch_assoc()) {
                $photoPath = $row['photo'] ? "uploads/" . $row['photo'] : "assets/img/default.png";
                $roleLabel = $row['role'] == 1 ? "Admin" : "User";

                echo "<tr>";
                echo "<td>" . $serial++ . "</td>";
                echo "<td>{$row['NAME']}</td>";
                echo "<td>{$row['EMAIL']}</td>";
                echo "<td><img src='$photoPath' width='50' height='50'></td>";
                echo "<td>$roleLabel</td>";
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
        exit;
    }






sendResponse("error", "Invalid action request!");
?>
