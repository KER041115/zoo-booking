<?php

require_once 'config/db.php';
$page_title = 'Welcome';
include 'includes/header.php';

$prices = getPrices();
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <h1>Welcome to Zoo Teruntum</h1>
        <p class="lead">Experience the wonders of wildlife in the heart of Kuantan</p>
        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="register.php" class="btn btn-success btn-lg me-2">
                <i class="fas fa-user-plus"></i> Register Now
            </a>
            <a href="login.php" class="btn btn-outline-light btn-lg">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        <?php else: ?>
            <a href="booking.php" class="btn btn-success btn-lg">
                <i class="fas fa-ticket-alt"></i> Book Tickets Now
            </a>
        <?php endif; ?>
    </div>
</section>

<!-- Features Section -->
<section class="container my-5">
    <h2 class="text-center mb-4">Why Visit Zoo Teruntum?</h2>
    <div class="row">
        <div class="col-md-4 text-center mb-4">
            <div class="display-1 text-success mb-3">
                <i class="fas fa-paw"></i>
            </div>
            <h3>200+ Animal Species</h3>
            <p class="text-muted">Home to over 200 species of animals from around the world</p>
        </div>
        <div class="col-md-4 text-center mb-4">
            <div class="display-1 text-success mb-3">
                <i class="fas fa-tree"></i>
            </div>
            <h3>Natural Habitat</h3>
            <p class="text-muted">Spacious enclosures designed to mimic natural habitats</p>
        </div>
        <div class="col-md-4 text-center mb-4">
            <div class="display-1 text-success mb-3">
                <i class="fas fa-users"></i>
            </div>
            <h3>Family Friendly</h3>
            <p class="text-muted">Perfect destination for family outings and school trips</p>
        </div>
    </div>
</section>

<!-- Ticket Pricing Section -->
<section class="bg-light py-5">
    <div class="container">
        <h2 class="text-center mb-4">Ticket Prices</h2>
        <div class="row">
            <?php foreach ($prices as $category => $price): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <h5 class="card-title text-success"><?= $category ?></h5>
                            <h2 class="text-primary">RM <?= number_format($price, 2) ?></h2>
                            <p class="card-text text-muted">
                                <?php
                                $descriptions = [
                                    'Malaysian Adult' => 'For Malaysian citizens aged 13-59',
                                    'Malaysian Child' => 'For Malaysian children aged 3-12',
                                    'Malaysian Senior' => 'For Malaysian senior citizens (60+)',
                                    'Foreigner Adult' => 'For foreign visitors aged 13-59',
                                    'Foreigner Child' => 'For foreign children aged 3-12'
                                ];
                                // 修复：不使用 ?? 运算符，改用 isset()
                                if (isset($descriptions[$category])) {
                                    echo $descriptions[$category];
                                } else {
                                    echo '';
                                }
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Operating Hours -->
<section class="container my-5">
    <h2 class="text-center mb-4">Operating Hours</h2>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Monday - Friday</strong></td>
                            <td>9:00 AM - 6:00 PM</td>
                        </tr>
                        <tr>
                            <td><strong>Saturday - Sunday</strong></td>
                            <td>9:00 AM - 7:00 PM</td>
                        </tr>
                        <tr>
                            <td><strong>Public Holidays</strong></td>
                            <td>9:00 AM - 7:00 PM</td>
                        </tr>
                    </table>
                    <div class="alert alert-info mt-3 mb-0">
                        <i class="fas fa-info-circle"></i> Last entry 1 hour before closing
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Location -->
<section class="container my-5">
    <h2 class="text-center mb-4">Find Us</h2>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-body">
                    <div class="ratio ratio-16x9">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3988.567123456789!2d103.123456!3d3.123456!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zM8KwMDcnMjQuNCJOIDEwM8KwMDcnMjIuNSJF!5e0!3m2!1sen!2smy!4v1234567890123!5m2!1sen!2smy" 
                            style="border:0;" 
                            allowfullscreen="">
                        </iframe>
                    </div>
                    <p class="text-center mt-3">
                        <i class="fas fa-map-marker-alt text-success"></i> 
                        Jalan Zoo Teruntum, 25200 Kuantan, Pahang
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>