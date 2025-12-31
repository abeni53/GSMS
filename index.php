<?php
include 'includes/db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Total - Gas Station Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body {
            background: #f8f9fa;
        }
        .hero {
            background: url('images/hero_bg.jpg') center/cover no-repeat;
            color: #fff;
            padding: 80px 0 60px 0;
            text-shadow: 1px 1px 8px #333;
        }
        .card {
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            border-radius: 12px;
            transition: transform 0.2s;
        }
        .card:hover {
            transform: translateY(-6px) scale(1.03);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }
        .navbar {
            margin-bottom: 0;
        }
        .about-section {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            padding: 32px;
            margin-bottom: 32px;
        }
        .btn-primary, .btn-outline-primary {
            border-radius: 24px;
        }
        .top-right-row {
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 100;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,123,255,0.10);
            padding: 4px 12px;
            display: flex;
            gap: 18px;
            align-items: center;
        }
        .top-right-row a {
            color: #007bff;
            font-weight: 500;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 8px;
            transition: background 0.2s;
        }
        .top-right-row a:hover {
            background: #eaf4ff;
        }
        @media (max-width: 576px) {
            .hero {
                padding: 40px 0 30px 0;
                text-align: center;
            }
            .top-right-row {
                position: static;
                justify-content: center;
                margin-top: 10px;
                box-shadow: none;
            }
            .top-right-row a {
                padding: 4px 8px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary position-relative">
        <div class="container position-relative">
            <a class="navbar-brand fw-bold" href="index.php">Total</a>
            <!-- Top right horizontal row -->
            <div class="top-right-row">
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
                <a href="#about" onclick="document.getElementById('about').scrollIntoView({behavior:'smooth'});return false;">About</a>
                <a href="#contact" onclick="document.getElementById('contact').scrollIntoView({behavior:'smooth'});return false;">Contact Us</a>
            </div>
        </div>
    </nav>

    <header class="hero text-center">
        <div class="container">
            <h1 class="display-4 fw-bold">Welcome to Total</h1>
            <p class="lead">Your one-stop solution for fuel, shopping, and car care.</p>
            <a href="login.php" class="btn btn-primary btn-lg mt-3 me-2">Login</a>
            <a href="register.php" class="btn btn-outline-light btn-lg mt-3">Register</a>
        </div>
    </header>

    <main class="container my-5">
        <!-- Gas types section with dynamic image -->
        <section class="mb-5">
            <h2 class="mb-4">Available Gas Types</h2>
            <div class="row">
                <?php
                $result = $conn->query("SELECT * FROM gas_types");
                while ($row = $result->fetch_assoc()) {
                    $gas_name = htmlspecialchars($row['gas_name']);
                    // format image name: lowercase + no spaces
                    $image_name = strtolower(str_replace(' ', '', $gas_name)) . '.jpg';
                    $image_path = 'images/' . $image_name;

                    if (!file_exists($image_path)) {
                        $image_path = 'images/gas_station.jpg'; // fallback image
                    }

                    echo '
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <img src="' . $image_path . '" class="card-img-top" alt="' . $gas_name . '">
                            <div class="card-body">
                                <h5 class="card-title">' . ucfirst($gas_name) . '</h5>
                                <p class="card-text">Price: ' . htmlspecialchars($row['price_per_liter']) . ' Birr/liter</p>
                                <p class="card-text">Stock: ' . htmlspecialchars($row['stock_liters']) . ' liters</p>
                            </div>
                        </div>
                    </div>';
                }
                ?>
            </div>
        </section>

        <!-- Our Services -->
        <section>
            <h2 class="mb-4">Our Services</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="images/supermarket.jpg" class="card-img-top" alt="Supermarket">
                        <div class="card-body">
                            <h5 class="card-title">Supermarket</h5>
                            <p class="card-text">Shop for groceries while refueling.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="images/car_wash.jpg" class="card-img-top" alt="Car Wash">
                        <div class="card-body">
                            <h5 class="card-title">Car Wash</h5>
                            <p class="card-text">Get your car sparkling clean.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="images/service.jpg" class="card-img-top" alt="Other Services">
                        <div class="card-body">
                            <h5 class="card-title">Other Services</h5>
                            <p class="card-text">We offer a range of services for your convenience.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- About Section -->
        <section class="about-section mb-5" id="about">
            <h2 class="mb-3">About Total</h2>
            <p>
                Total (Gas Station Management System) helps you manage fuel sales, track inventory, and offer additional services like a supermarket and car wash.
                Our platform is designed for efficiency, reliability, and customer satisfaction.
                <br>
                <em>Replace this text with your own description.</em>
            </p>
        </section>

        <!-- Contact Us -->
        <section class="mb-5" id="contact">
            <h2 class="mb-4">Contact Us</h2>
            <form>
                <div class="mb-3">
                    <input type="text" class="form-control" placeholder="Your Name" required>
                </div>
                <div class="mb-3">
                    <input type="email" class="form-control" placeholder="Your Email" required>
                </div>
                <div class="mb-3">
                    <textarea class="form-control" rows="3" placeholder="Your Message" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Send Message</button>
            </form>
        </section>

        <!-- Testimonials 
        <section class="mb-5">
            <h2 class="mb-4">Customer Testimonials</h2>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <div class="card p-3">
                        <blockquote class="blockquote mb-0">
                            <p>"Great service and friendly staff. Highly recommended!"</p>
                            <footer class="blockquote-footer">Amanuel, Addis Ababa</footer>
                        </blockquote>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card p-3">
                        <blockquote class="blockquote mb-0">
                            <p>"Clean station and fast supermarket checkout."</p>
                            <footer class="blockquote-footer">Selam, Hawassa</footer>
                        </blockquote>
                    </div>
                </div>
            </div>
        </section>
        -->
    </main>

    <footer class="bg-dark text-white text-center py-3">
        <p>&copy; 2025 Total. All rights reserved.</p>
        <p>Contact: <a href="mailto:info@totalethiopia.com" class="text-white">info@totalethiopia.com</a> | Phone: +251-11-1234567</p>
        <div>
            <a href="#" class="text-white me-2"><i class="bi bi-facebook"></i> Facebook</a>
            <a href="#" class="text-white me-2"><i class="bi bi-twitter"></i> Twitter</a>
            <a href="#" class="text-white"><i class="bi bi-instagram"></i> Instagram</a>
        </div>
    </footer>

    <button onclick="window.scrollTo({top: 0, behavior: 'smooth'});" 
            style="position:fixed;bottom:30px;right:30px;z-index:999;" 
            class="btn btn-primary rounded-circle">
        <i class="bi bi-arrow-up"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
