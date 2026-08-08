<?php
/**
 * BlogSphere CMS - Contact Us Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$db = Database::getInstance();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $token   = $_POST['csrf_token'] ?? '';
    $name    = sanitize($_POST['name'] ?? '');
    $email   = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Please refresh the page.';
    } elseif (empty($name) || !$email || empty($subject) || empty($message)) {
        $error = 'Please complete all required fields with a valid email address.';
    } else {
        $stmt = $db->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (:name, :email, :subject, :message)");
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':subject' => $subject,
            ':message' => $message
        ]);

        $success = 'Thank you for reaching out! Your message has been sent successfully. Our support team will get back to you shortly.';
    }
}

$email_val   = get_setting('contact_email', 'contact@blogsphere.com');
$phone_val   = get_setting('contact_phone', '+1 (800) 555-0199');
$address_val = get_setting('contact_address', '100 Tech Blvd, Silicon Valley, CA 94025, United States');

$page_title = "Contact Us | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<section class="py-5 gradient-bg text-white">
    <div class="container text-center">
        <h1 class="display-4 fw-extrabold mb-2">Get in Touch</h1>
        <p class="fs-5 opacity-90 mb-0">Have questions, feedback, or sponsorship inquiries? We'd love to hear from you.</p>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4 mb-5">
        <div class="col-md-4" data-aos="fade-up">
            <div class="card border-0 glassmorphism p-4 rounded-4 shadow-sm text-center h-100">
                <div class="icon-circle bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="fas fa-map-marker-alt fs-4"></i>
                </div>
                <h5 class="fw-bold text-dark dark-text-light">Headquarters</h5>
                <p class="text-muted small mb-0"><?= sanitize($address_val) ?></p>
            </div>
        </div>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
            <div class="card border-0 glassmorphism p-4 rounded-4 shadow-sm text-center h-100">
                <div class="icon-circle bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="fas fa-envelope fs-4"></i>
                </div>
                <h5 class="fw-bold text-dark dark-text-light">Email Us</h5>
                <p class="text-muted small mb-0"><a href="mailto:<?= sanitize($email_val) ?>" class="text-decoration-none text-muted"><?= sanitize($email_val) ?></a></p>
            </div>
        </div>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
            <div class="card border-0 glassmorphism p-4 rounded-4 shadow-sm text-center h-100">
                <div class="icon-circle bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="fas fa-phone-alt fs-4"></i>
                </div>
                <h5 class="fw-bold text-dark dark-text-light">Call Us</h5>
                <p class="text-muted small mb-0"><?= sanitize($phone_val) ?></p>
            </div>
        </div>
    </div>

    <div class="row g-5">
        <!-- Contact Form -->
        <div class="col-lg-7" data-aos="fade-right">
            <div class="card border-0 glassmorphism rounded-4 p-4 p-md-5 shadow-sm">
                <h3 class="fw-bold mb-4 text-dark dark-text-light">Send Us a Message</h3>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-3 mb-4"><?= sanitize($error) ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success rounded-3 mb-4"><?= sanitize($success) ?></div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>contact.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-muted">Your Name *</label>
                            <input type="text" name="name" class="form-control rounded-3 border-0 bg-light-subtle py-2" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-muted">Your Email *</label>
                            <input type="email" name="email" class="form-control rounded-3 border-0 bg-light-subtle py-2" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-muted">Subject *</label>
                        <input type="text" name="subject" class="form-control rounded-3 border-0 bg-light-subtle py-2" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-muted">Message *</label>
                        <textarea name="message" rows="5" class="form-control rounded-3 border-0 bg-light-subtle py-2" required></textarea>
                    </div>
                    <button type="submit" name="submit_contact" class="btn btn-primary rounded-pill px-5 py-3 fw-bold shadow-sm">Send Message <i class="fas fa-paper-plane ms-2"></i></button>
                </form>
            </div>
        </div>

        <!-- Google Maps Embed Placeholder -->
        <div class="col-lg-5" data-aos="fade-left">
            <div class="card border-0 glassmorphism rounded-4 overflow-hidden shadow-sm h-100">
                <div class="ratio ratio-4x3 h-100">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3168.639290621062!2d-122.0838511!3d37.4219999!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x808fba02425dad8f%3A0x6c296c66619367e0!2sGoogleplex!5e0!3m2!1sen!2sus!4v1620000000000!5m2!1sen!2sus" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
