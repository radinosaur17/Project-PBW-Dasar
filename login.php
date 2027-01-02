<?php
// memulai session atau melanjutkan session yang sudah ada
session_start();

// menyertakan code dari file connection.php
require_once "connection.php";

// check jika sudah ada user yang login arahkan ke halaman admin
if (isset($_SESSION['username'])) {
    header("location:admin.php");
    exit;
}

$error_message = '';
$username_value = '';

// check apakah ada request dengan method POST yang dilakukan
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // ambil nilai input
    $userInput = trim($_POST['user'] ?? '');
    $passInput = $_POST['pass'] ?? '';
    $username_value = $userInput;

    // Validasi input kosong
    if ($userInput === '') {
        $error_message = "Username tidak boleh kosong!";
    } elseif ($passInput === '') {
        $error_message = "Password tidak boleh kosong!";
    } else {
        // prepared statement untuk mengambil hash password berdasarkan username
        $stmt = $conn->prepare("SELECT id, username, password FROM user WHERE username = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $userInput);
            $stmt->execute();
            $hasil = $stmt->get_result();
            $row = $hasil->fetch_assoc();
            $stmt->close();

            // Verifikasi password menggunakan password_verify()
            if ($row && password_verify($passInput, $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $row['id'];
                $_SESSION['username'] = $row['username'];

                header("location:admin.php");
                exit;
            } else {
                $error_message = "Username atau password salah.";
            }
        } else {
            $error_message = "Terjadi kesalahan pada server. Silakan coba lagi.";
        }
    }
}
?>
<!doctype html>
<html lang="id">
    <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login | Dino'sJEPRET</title>
    <link rel="icon" type="image/png" href="img/logo-dino.png" />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"
    />
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
      crossorigin="anonymous"
    />
    </head>
    <body class="bg-danger-subtle">

    <div class="container mt-5 pt-5">
        <div class="row">
            <div class="col-12 col-sm-8 col-md-6 col-lg-5 m-auto">
                <div class="card border-0 shadow rounded-5">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-3">
                            <i class="bi bi-person-circle h1 display-4"></i>
                            <p class="mb-0 fw-semibold">Dino'sJEPRET</p>
                            <small class="text-muted">Silakan login untuk mengelola jurnal &amp; galeri</small>
                            <hr />
                        </div>

                        <?php if ($error_message !== ''): ?>
                            <div class="alert alert-danger alert-dismissible fade show rounded-4" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <form action="" method="post" id="loginForm" novalidate>
                            <input
                            type="text"
                            name="user"
                            id="user"
                            class="form-control my-3 py-2 rounded-4"
                            placeholder="Username"
                            value="<?= htmlspecialchars($username_value, ENT_QUOTES, 'UTF-8') ?>"
                            autocomplete="username"
                            required
                            />

                            <input
                            type="password"
                            name="pass"
                            id="pass"
                            class="form-control my-3 py-2 rounded-4"
                            placeholder="Password"
                            autocomplete="current-password"
                            required
                            />

                            <div class="text-center my-3 d-grid">
                                <button type="submit" class="btn btn-danger rounded-4 py-2">Login</button>
                            </div>
                        </form>

                        <div class="text-center mt-3">
                            <a href="index.php" class="text-decoration-none text-secondary small">
                                <i class="bi bi-arrow-left me-1"></i>Kembali ke halaman utama
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.getElementById("loginForm").addEventListener("submit", function(event) {
        const user = document.getElementById("user").value.trim();
        const pass = document.getElementById("pass").value.trim();

        if (user === "") {
            alert("Username tidak boleh kosong!");
            event.preventDefault();
            return;
        }

        if (pass === "") {
            alert("Password tidak boleh kosong!");
            event.preventDefault();
            return;
        }
    });
    </script>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
      crossorigin="anonymous"
    ></script>
    </body>
</html>
