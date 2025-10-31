<?php
    session_start();
    include 'includes/db.php';
    include 'includes/functions.php';

    // Redirect to login if not logged in
    // if (!isset($_SESSION['user_id']) && (!isset($_GET['page']) || $_GET['page'] !== 'login')) {
    //     header("Location: index.php?page=login");
    //     exit;
    // }
?>

<!-- ================ HTML ================ -->
<!DOCTYPE html>
<html>
<head>
    <title>User Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav>

    <!-- NAV BAR  -->
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="index.php?page=home">Home</a>
            <?php if ($_SESSION['user_role'] == 1): ?>

                 <!-- logged in -->
                <a href="index.php?page=add_user">Add User</a>
                <a href="index.php?page=bulk_upload">Bulk Upload</a>
            <?php endif; ?>
            <a href="index.php?page=list_users">List Users</a>
            <a href="index.php?page=logout">Logout</a>
        <?php else: ?>
            <!-- not logged in -->
            <a href="index.php?page=login">Login</a>
            <a href="index.php?page=register">Create Account</a>
        <?php endif; ?>
    </nav>

    <main>
        <?php
            $page = isset($_GET['page']) ? $_GET['page'] : 'home';
            // take page input
            switch ($page) {
                case 'login':
                    include 'tasks/login.php';
                    break;
                case 'add_user':
                    include 'tasks/add_user.php';
                    break;
                case 'list_users':
                    include 'tasks/list_users.php';
                    break;
                case 'edit_user':
                    include 'tasks/edit_user.php';
                    break;
                case 'logout':
                    include 'tasks/logout.php';
                    break;
                case 'register':
                    include 'tasks/register.php';
                    break;
                case 'bulk_upload':
                    include 'tasks/bulk_upload.php';
                    break;
                default:
                    include 'tasks/home.php';
                    break;
            }
        ?>
    </main> 

    <!-- Popup Container -->
    <div class="popup-overlay" id="popupOverlay">
    <div class="popup" id="popupBox">
        <div class="popup-icon" id="popupIcon"></div>
        <h3 id="popupTitle"></h3>
        <p id="popupMessage"></p>
        <div id="popupButtons"></div>
    </div>
    </div>

    <!-- Full Image Preview Popup -->
    <div id="imagePopupOverlay" style="
        display:none; 
        position:fixed; 
        top:0; left:0; right:0; bottom:0; 
        background:rgba(0,0,0,0.8); 
        justify-content:center; 
        align-items:center;
        z-index:9999;
    ">
    <img id="fullImagePreview" src="" 
        style="max-width:90%; max-height:90%; border-radius:10px; box-shadow:0 0 15px rgba(255,255,255,0.3); cursor:pointer;">
    </div>

    <script src="assets/js/main.js"></script>  
    <!-- landing to main.js -->
</body>

</html>

