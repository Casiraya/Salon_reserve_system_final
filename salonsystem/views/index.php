<?php
// index.php
require_once __DIR__ . '/../config/database.php'; 

function getServices($pdo, $category) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE category = :category ORDER BY service_id ASC");
    $stmt->execute(['category' => $category]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$hairServices = getServices($pdo, 'hair');
$skinServices = getServices($pdo, 'skin');
$nailServices = getServices($pdo, 'nails'); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vika de Luxe | Salon System</title>
    <link href="https://fonts.googleapis.com/css?family=Quicksand:400,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/salonsystem/assets/css/index.css?v=<?php echo time(); ?>">
    <style>
        html { scroll-behavior: smooth; }
        
        /* Modal Styles */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.6); display: none;
            justify-content: center; align-items: center; z-index: 2000;
            backdrop-filter: blur(4px);
        }
        .modal-content {
            background: white; padding: 40px 30px; border-radius: 15px;
            width: 90%; max-width: 450px; text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2); position: relative;
            border: 1px solid #ffe4e6; animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-content h3 { color: #ff4e97; margin-bottom: 10px; font-size: 1.8rem; font-weight: 700; font-family: Georgia, serif; }
        .modal-content p { color: #666; margin-bottom: 25px; font-size: 1rem; line-height: 1.6; }
        .success-icon { font-size: 4rem; color: #28a745; margin-bottom: 20px; display: block; }
        .close-btn {
            background: linear-gradient(135deg, #ff4e97 0%, #ff8eb4 100%); color: white; border: none;
            padding: 10px 20px; border-radius: 8px; font-size: 1rem; cursor: pointer; transition: transform 0.2s;
        }
        .close-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(255, 78, 151, 0.3); }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="brand">
        <span class="menu-btn" onclick="openNav()">&#9776;</span>
        <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
        <h1 class="name">Vika de Luxe</h1>
    </div>
    <div class="navbar-links">
        <a href="/salonsystem/views/login.php" class="book-now">Book Now</a>
    </div>
</nav>

<div id="mySidenav" class="sidenav">
    <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
    <div class="sidenav-content">
        <a href="#home" onclick="closeNav()">Home</a>
        <a href="#about-us" onclick="closeNav()">About Us</a>
        <a href="#services" onclick="closeNav()">Services</a>
        <a href="#gallery" onclick="closeNav()">Gallery</a>
        <a href="#contact-us" onclick="closeNav()">Contact</a>
    </div>
</div>

<div id="home" class="home">
    <img src="/salonsystem/assets/img/background-picture-home.jpg" alt="bg-home" class="bg-home">
    <div class="home-des">
        <span class="welcome">Welcome to</span>
        <span class="highlight">Vika de Luxe</span>
        <p style="margin-top: 15px; font-size: 1.2rem; color: #ff69b4;">destination for expert hair, nail, and skin care. Experience beauty, confidence, and relaxation all in one place.</p>
    </div>
</div>

<div id="gallery" class="gallery">
    <h1 class="gallery-title">View Our Works</h1>
    <div class="gallery-images">
        <img src="/salonsystem/assets/img/image-1.jpg" alt="image-1">
        <img src="/salonsystem/assets/img/image-2.jpg" alt="image-2"> 
        <img src="/salonsystem/assets/img/image-3.jpg" alt="image-3"> 
        <img src="/salonsystem/assets/img/image-4.jpg" alt="image-4"> 
        <img src="/salonsystem/assets/img/image-5.jpg" alt="image-5"> 
        <img src="/salonsystem/assets/img/image-6.jpg" alt="image-6"> 
        <img src="/salonsystem/assets/img/image-7.jpg" alt="image-7"> 
        <img src="/salonsystem/assets/img/image-8.jpg" alt="image-8"> 
        <img src="/salonsystem/assets/img/image-9.jpg" alt="image-9"> 
        <img src="/salonsystem/assets/img/image-10.jpg" alt="image-10"> 
    </div>
</div>

<div id="about-us">
    <div class="about-us-wrapper">
        <div class="about-us-bg">
            <img src="/salonsystem/assets/img/side-2.jpg" alt="side-2">
        </div>
        <div class="about-us-container">
            <div class="about-us">
                <h1 class="about-title">About Us</h1>
                <p class="about-des">
                    At Vika de Luxe, we are dedicated to providing exceptional beauty services that enhance your natural beauty and boost your confidence. Our team of skilled professionals specializes in hair styling, nail care, and skin treatments, using only the highest quality products to ensure you receive the best care possible. We believe that beauty is more than just appearance; it's about how you feel inside. That's why we strive to create a welcoming and relaxing environment where you can unwind and indulge in self-care.
                </p>
            </div>
        </div>
    </div>

    <div class="why-choose-us-wrapper">
        <div class="why-choose-us-bg">
            <img src="/salonsystem/assets/img/side-1.jpg" alt="side-1">
        </div>
        <div class="why-choose-us-container">
            <div class="why-choose-us"> 
                <h1 class="why-title">Why Our Clients Choose Us</h1>
                <p class="why-des">
                    We deliver expert hair, nail, and skin care services with personalized attention, a welcoming atmosphere, and exceptional quality, leaving every client confident and refreshed.
                </p>
            </div>
        </div>
    </div>
</div>

<div id="services" class="services-container">
    <h1 class="services-title">Our Services</h1>

    <div class="service-card-wrapper">
        <img src="/salonsystem/assets/img/bg-services.jpg" alt="bg-services" class="bg-services">
        <div class="hair-care-card">
            <h1 class="hair-care-title">Hair Care</h1>
            <p class="hair-care-des">Experience expert hair care services including haircuts, coloring, and styling.</p>
            <table class="hair-care-table">
                <thead><tr><th>Service Name</th><th>Duration</th><th>Price (₱)</th></tr></thead>
                <tbody>
                    <?php foreach($hairServices as $service): ?>
                        <tr>
                            <td><?= htmlspecialchars($service['service_name']); ?></td>
                            <td><?= htmlspecialchars($service['duration_minutes']); ?> mins</td>
                            <td><?= htmlspecialchars($service['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="service-card-wrapper">
        <img src="/salonsystem/assets/img/bg-services.jpg" alt="bg-services" class="bg-services">
        <div class="nail-care-card">
            <h1 class="nail-care-title">Nail Care</h1>
            <p class="nail-care-des">Indulge in luxurious nail care services including manicures, pedicures, and nail art.</p>
            <table class="nail-care-table">
                <thead><tr><th>Service Name</th><th>Duration</th><th>Price (₱)</th></tr></thead>
                <tbody>
                    <?php foreach($nailServices as $service): ?>
                        <tr>
                            <td><?= htmlspecialchars($service['service_name']); ?></td>
                            <td><?= htmlspecialchars($service['duration_minutes']); ?> mins</td>
                            <td><?= htmlspecialchars($service['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="service-card-wrapper">
        <img src="/salonsystem/assets/img/bg-services.jpg" alt="bg-services" class="bg-services">
        <div class="skin-care-card">
            <h1 class="skin-care-title">Skin Care</h1>
            <p class="skin-care-des">Pamper yourself with our premium skin care treatments, including facials, waxing, and professional make-up.</p>
            <table class="skin-care-table">
                <thead><tr><th>Service Name</th><th>Duration</th><th>Price (₱)</th></tr></thead>
                <tbody>
                    <?php foreach($skinServices as $service): ?>
                        <tr>
                            <td><?= htmlspecialchars($service['service_name']); ?></td>
                            <td><?= htmlspecialchars($service['duration_minutes']); ?> mins</td>
                            <td><?= htmlspecialchars($service['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table> 
        </div>
    </div>
</div>

<div id="contact-us" class="contact-us-container">
    <img src="/salonsystem/assets/img/contact-bg.jpg" alt="bg-contact-us" class="bg-contact-us">
    <h1 class="contact-us-title">Contact Us</h1>
    <p class="contact-us-des">Have questions or want to reach out to us?</p>
    <div class="contact-us-form">
        <form action="/salonsystem/controllers/userController.php?a=submit_inquiry" method="POST">
            <input type="text" name="first_name" placeholder="Your First Name" required>
            <input type="text" name="last_name" placeholder="Your Last Name" required>
            <input type="email" name="email" placeholder="Your Email" required>
            <textarea name="message" placeholder="Your Message" required></textarea>
            <button type="submit">Send Message</button>
        </form>
    </div>
    <div class="socials">
        <p class="socials-des">Follow us on</p>
        <a href="#"><img src="/salonsystem/assets/img/facebook-icon.png" alt="facebook-icon"></a>
        <a href="#"><img src="/salonsystem/assets/img/instagram-icon.jpg" alt="instagram-icon"></a>
        <a href="#"><img src="/salonsystem/assets/img/email-icon.png" alt="email-icon"></a>
    </div>
</div>

<div id="successModal" class="modal-overlay">
    <div class="modal-content">
        <span class="success-icon">✓</span>
        <h3>Message Sent!</h3>
        <p>Thank you for reaching out. Our team will contact you shortly.</p>
        <button class="close-btn" onclick="closeModal()">Close</button>
    </div>
</div>

<script>
    function openNav() {
        var nav = document.getElementById("mySidenav");
        if (window.innerWidth <= 768) { nav.style.width = "100%"; } 
        else { nav.style.width = "280px"; }
        nav.classList.add("active");
    }
    function closeNav() {
        var nav = document.getElementById("mySidenav");
        nav.style.width = "0";
        nav.classList.remove("active");
    }
    function closeModal() {
        document.getElementById('successModal').style.display = 'none';
        window.history.replaceState(null, null, window.location.pathname + "#contact-us");
    }
</script>

<?php if (isset($_GET['inquiry']) && $_GET['inquiry'] == 'success'): ?>
<script>document.getElementById('successModal').style.display = 'flex';</script>
<?php endif; ?>

</body>
</html>