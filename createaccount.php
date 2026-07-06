<?php
session_start();

require_once 'db.php';

$message = "";

if(isset($_POST['register'])){

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $token = bin2hex(random_bytes(16));

    $role = "patient";

    $check = "SELECT * FROM users
              WHERE username=?
              OR email=?
              LIMIT 1";

    $stmt = mysqli_prepare($conn, $check);
    mysqli_stmt_bind_param($stmt, "ss", $username, $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($result) > 0){

        $message = "Account already exists!";

    } else {

        $sql = "INSERT INTO users
                (username,email,phone,password,role,email_verified,verification_token)
                VALUES
                (?,?,?,?,?,0,?)";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssss", $username, $email, $phone, $password, $role, $token);

        if(mysqli_stmt_execute($stmt)){

            $user_id = mysqli_insert_id($conn);

            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $role;

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== "off") ? "https" : "http";
            $verify_link = $scheme . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify_email.php?token=" . $token;
            $subject = "Verify your Tumaini account";
            $body = "Hello $username,\n\nPlease verify your Tumaini account using this link:\n$verify_link";
            @mail($email, $subject, $body);

            header("Location: patient.php?created=1");
            exit();

        } else {

            $message = 'Error creating account';

        }

    }

}
?>

<!DOCTYPE html>
<html lang="en">

    <head>

        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Create Patient Account</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet">

        <style>

            :root{
                --page-overlay:rgba(8, 20, 35, 0.60);
                --card-background:rgba(255, 255, 255, 0.94);
                --main-text:#102033;
                --muted-text:#617086;
                --input-border:#c9d4e4;
                --primary-blue:#0b84d8;
                --primary-blue-dark:#075f9e;
                --soft-blue:#eef7ff;
                --error-red:#b42318;
                --white:#ffffff;
                --shadow:rgba(15, 23, 42, 0.28);
            }

            *{
                margin:0;
                padding:0;
                box-sizing:border-box;
            }

            body{
                min-height:100vh;
                display:flex;
                justify-content:center;
                align-items:center;
                padding:20px;
                font-family:Arial, sans-serif;
                background:
                    linear-gradient(var(--page-overlay), var(--page-overlay)),
                    url('https://images.unsplash.com/photo-1584982751601-97dcc096659c?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
            }

            .register-box{
                width:100%;
                max-width:420px;
                background:var(--card-background);
                padding:40px;
                border:1px solid rgba(255, 255, 255, 0.72);
                border-radius:18px;
                box-shadow:0 16px 40px var(--shadow);
            }

            .register-box h2{
                text-align:center;
                margin-bottom:25px;
                color:var(--main-text);
                font-size:30px;
            }

            .form-control{
                height:48px;
                border:1px solid var(--input-border);
                border-radius:8px;
                margin-bottom:18px;
                color:var(--main-text);
            }

            .form-control:focus{
                border-color:var(--primary-blue);
                box-shadow:0 0 0 0.2rem rgba(11, 132, 216, 0.18);
            }

            .btn-register{
                width:100%;
                height:48px;
                border:none;
                border-radius:8px;
                background:var(--primary-blue);
                color:var(--white);
                font-size:18px;
                transition:background 0.3s ease, transform 0.2s ease;
            }

            .btn-register:hover{
                background:var(--primary-blue-dark);
                transform:translateY(-1px);
            }

            .login-link{
                text-align:center;
                margin-top:20px;
            }

            .login-link a{
                text-decoration:none;
                color:var(--primary-blue);
                font-weight:600;
            }

            .login-link a:hover{
                color:var(--primary-blue-dark);
                text-decoration:underline;
            }

            .role-box{
                background:var(--soft-blue);
                border:1px solid var(--input-border);
                padding:12px;
                border-radius:8px;
                margin-bottom:18px;
                text-align:center;
                font-weight:bold;
                color:var(--primary-blue-dark);
            }

            .show-password{
                margin-bottom:15px;
                font-size:14px;
                color:var(--main-text);
            }

            .popup-error{
                position:fixed;
                top:20px;
                right:20px;
                background:var(--error-red);
                color:var(--white);
                padding:15px 25px;
                border-radius:10px;
                box-shadow:0 8px 20px var(--shadow);
                z-index:9999;
            }

            @keyframes slideIn{
                from{
                    opacity:0;
                    transform:translateX(100px);
                }

                to{
                    opacity:1;
                    transform:translateX(0);
                }
            }

            @media(max-width:480px){
                .register-box{
                    padding:30px 24px;
                }
            }

        </style>

</head>

<body>

    <div class="register-box">

        <h2>Create Account</h2>

        <form method="POST">

            <input type="text"
            name="username"
            class="form-control"
            placeholder="Enter Username"
            required>

            <input type="email"
            name="email"
            class="form-control"
            placeholder="Enter Email Address"
            required>

            <input type="text"
            name="phone"
            class="form-control"
            placeholder="Enter Phone Number"
            required>

            <input type="password"
            name="password"
            id="password"
            class="form-control"
            placeholder="Enter Password"
            required>

            <div class="show-password">
                <input type="checkbox" id="showPassword">
                <label for="showPassword">Show Password</label>
            </div>

            <div class="role-box">
                Role: Patient
            </div>

            <button type="submit"
                name="register"
                class="btn-register">

                Create Account

            </button>

        </form>

        <div class="login-link">
            Already have an account?
            <a href="login.php">Login Here</a>
        </div>

    </div>

    <?php if($message != "") { ?>

        <div class="popup-error" id="popupError">
            <?php echo $message; ?>
        </div>

        <script>
            setTimeout(function(){
                document.getElementById("popupError").style.display = "none";
            },4000);
        </script>

    <?php } ?>

    <script>
        let showPassword = document.getElementById("showPassword");
        let password = document.getElementById("password");

        if(showPassword && password){
            showPassword.addEventListener("change", function(){
                password.type = showPassword.checked ? "text" : "password";
            });
        }
    </script>

</body>
</html>
