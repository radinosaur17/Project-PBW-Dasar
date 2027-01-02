<?php
// memulai session
session_start();

// memanggil koneksi database
require_once "connection.php";

// memeriksa apakah user sudah login
if (!isset($_SESSION['username'])) {
    header("location:login.php");
    exit;
}

// Whitelist halaman yang diizinkan untuk mencegah Local File Inclusion (LFI)
$allowed_pages = ['dashboard', 'article', 'gallery'];
$requested_page = isset($_GET['page']) ? strtolower(trim((string) $_GET['page'])) : 'dashboard';
$page = in_array($requested_page, $allowed_pages, true) ? $requested_page : 'dashboard';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>Dino'sJEPRET | Admin</title>

    <link rel="icon" type="image/png" href="img/logo-dino.png" />

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"
    />

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    />

    <!-- JQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

</head>

<body class="min-vh-100 d-flex flex-column">

    <!-- nav begin -->
    <nav class="navbar navbar-expand-sm bg-body-tertiary sticky-top bg-danger-subtle">

        <div class="container">

            <a class="navbar-brand" href="index.php">
                Dino'sJEPRET
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent"
                aria-controls="navbarSupportedContent"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSupportedContent">

                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 text-dark">

                    <li class="nav-item">
                        <a class="nav-link<?= $page === 'dashboard' ? ' active fw-semibold' : '' ?>" href="admin.php?page=dashboard">
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link<?= $page === 'article' ? ' active fw-semibold' : '' ?>" href="admin.php?page=article">
                            Article
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link<?= $page === 'gallery' ? ' active fw-semibold' : '' ?>" href="admin.php?page=gallery">
                            Gallery
                        </a>
                    </li>

                    <li class="nav-item dropdown">

                        <a
                            class="nav-link dropdown-toggle text-danger fw-bold"
                            href="#"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
                        </a>

                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item" href="logout.php">
                                    Logout
                                </a>
                            </li>
                        </ul>

                    </li>

                </ul>
            </div>
        </div>
    </nav>
    <!-- nav end -->


    <!-- content begin -->
    <section id="content" class="p-5 flex-grow-1">
		<div class="container">

			<?php if ($requested_page !== $page): ?>
				<div class="alert alert-warning alert-dismissible fade show" role="alert">
					Halaman yang diminta tidak valid. Dialihkan ke Dashboard.
					<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
				</div>
			<?php endif; ?>

			<h4 class="lead display-6 pb-2 border-bottom border-danger-subtle text-capitalize">
				<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>
			</h4>

			<?php
			include __DIR__ . '/' . $page . '.php';
			?>

		</div>
	</section>
    <!-- content end -->


    <!-- footer begin -->
    <footer class="text-center p-3 bg-danger-subtle">

        <div>
            <a href="https://www.instagram.com/udinusofficial">
                <i class="bi bi-instagram h2 p-2 text-dark"></i>
            </a>

            <a href="https://twitter.com/udinusofficial">
                <i class="bi bi-twitter h2 p-2 text-dark"></i>
            </a>

            <a href="https://wa.me/+62812685577">
                <i class="bi bi-whatsapp h2 p-2 text-dark"></i>
            </a>
        </div>

        <div>Dino'sJEPRET &copy; 2026</div>

    </footer>
    <!-- footer end -->


    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    ></script>

</body>
</html>
