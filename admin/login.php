<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($csrfToken)) {
        $error = 'Security check failed. Please refresh the page.';
    } else {

        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'All fields are required.';
        } else {

            $db = getDBConnection();

            $stmt = $db->prepare(
                'SELECT * FROM admins WHERE email = :email LIMIT 1'
            );

            $stmt->execute([
                'email' => $email
            ]);

            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {

                session_regenerate_id(true);

                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_name'] = $admin['name'];

                header('Location: dashboard.php');
                exit;
            }

            $error = 'Invalid email or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Admin Login | Mayuri Zala Portfolio</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Inter',sans-serif;
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:
    linear-gradient(
    135deg,
    #f8fafc,
    #eef2f7,
    #f8fafc
    );
}

.login-card{
    width:100%;
    max-width:430px;
    background:rgba(255,255,255,.90);
    backdrop-filter:blur(15px);
    border:1px solid rgba(255,255,255,.4);
    border-radius:25px;
    padding:45px;
    box-shadow:
    0 25px 50px rgba(7,42,69,.12);
}

.login-icon{
    width:80px;
    height:80px;
    margin:auto;
    margin-bottom:20px;
    border-radius:50%;
    background:#072A45;
    color:#fff;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:32px;
}

.login-title{
    text-align:center;
    font-size:32px;
    color:#072A45;
    font-weight:800;
    margin-bottom:10px;
}

.login-subtitle{
    text-align:center;
    color:#64748b;
    margin-bottom:35px;
}

.form-group{
    margin-bottom:22px;
}

.form-group label{
    display:block;
    margin-bottom:8px;
    color:#072A45;
    font-weight:600;
}

.form-control{
    width:100%;
    padding:15px;
    border:1px solid #dbe2ea;
    border-radius:12px;
    font-size:15px;
    outline:none;
    transition:.3s;
}

.form-control:focus{
    border-color:#072A45;
    box-shadow:
    0 0 0 4px rgba(7,42,69,.10);
}

.btn{
    width:100%;
    border:none;
    padding:15px;
    border-radius:12px;
    background:#072A45;
    color:#fff;
    font-size:16px;
    font-weight:700;
    cursor:pointer;
    transition:.3s;
}

.btn:hover{
    background:#0c4269;
    transform:translateY(-2px);
}

.alert{
    margin-bottom:20px;
    padding:14px;
    border-radius:12px;
    background:#fee2e2;
    color:#991b1b;
    border:1px solid #fecaca;
}

@media(max-width:500px){

    .login-card{
        margin:20px;
        padding:30px;
    }

    .login-title{
        font-size:28px;
    }
}

</style>
</head>

<body>

<div class="login-card">

    <div class="login-icon">
        <i class="fa-solid fa-user-shield"></i>
    </div>

    <h1 class="login-title">
        Admin Login
    </h1>

    <p class="login-subtitle">
        Welcome back, Mayuri 👋
    </p>

    <?php if ($error): ?>
        <div class="alert">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= generateCSRFToken() ?>"
        >

        <div class="form-group">
            <label>Email Address</label>

            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="mayuri@website.com"
                required
            >
        </div>

        <div class="form-group">
            <label>Password</label>

            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="••••••••"
                required
            >
        </div>

        <button class="btn" type="submit">
            <i class="fa-solid fa-right-to-bracket"></i>
            Login
        </button>

    </form>

</div>

</body>
</html>
```
