
<?php
include_once(__DIR__ . "/../conn/config.php");
include_once(__DIR__ . "/../util/function.php");

$contact = get_contact();
?>
<!-- Start of Footer  section
	============================================= -->
<footer id="inv-footer" class="inv-footer-section" data-background="<?= BASE_URL ?>assets/img/bg/footer-bg1.jpg">
	<div class="inv-footer-content-area position-relative">
		<span class="inv-footer-shape position-absolute"><img src="<?= BASE_URL ?>assets/img/shape/footer-shape1.png"
				alt=""></span>
		<div class="container">
			<div class="inv-footer-content">
				<div class="row">
					<div class="col-lg-3 col-md-6">
						<div class="inv-footer-widget">
							<div class="logo-widget">
								<div class="brand-logo footer-logo w-50 ">
									<a href="#"><img src="<?= BASE_URL ?>assets/img/logo/dwt-white-logo.png"
											class="footer-log" alt=""></a>
								</div>
								<p>Digital Web Trackers, a company started in 2013, has already made its footsteps in
									the world of digital marketing.</p>
								<div class="logo-cta-info">
									<div class="cta-info d-flex align-items-center">
										<div class="inner-icon d-flex justify-content-center align-items-center">
											<i class="fa-solid fa-location-dot"></i>
										</div>
										<div class="inner-text">
											<?= $contact['address'] ?>
										</div>
									</div>
									<div class="cta-info d-flex align-items-center">
										<div class="inner-icon d-flex justify-content-center align-items-center">
											<i class="fa-solid fa-envelope"></i>
										</div>
										<div class="inner-text">
											<?= $contact['email'] ?>
										</div>
									</div>
									<div class="cta-info d-flex align-items-center">
										<div class="inner-icon d-flex justify-content-center align-items-center">
											<i class="fa-solid fa-phone"></i>
										</div>
										<div class="inner-text">
											<span><a href="tel:+91<?= $contact['phone'] ?>"
													class="text-decoration-none text-light">+91
													<?= $contact['phone'] ?></a></span>
										</div>
									</div>
									<div class="inv-btn text-uppercase">
										<a href="<?= BASE_URL ?>payment/">Pay Online</a>
									</div>
								</div>
							</div>
						</div>
					</div>
					<div class="col-lg-3  col-md-6">
						<div class="inv-footer-widget">
							<div class="recent-blog-widget">
								<div class="widget-title">
									<span>Clean & Flexible</span>
									<h3>Get To Know Us</h3>
								</div>
								<ul class="ul_li_block text-white">
									<li><a class="text-decoration-none text-white ms-2" href="<?= BASE_URL ?>">Home</a>
									</li>
									<li><a class="text-decoration-none text-white ms-2"
											href="<?= BASE_URL ?>about/">About
											Company</a></li>
									<li><a class="text-decoration-none text-white ms-2" href="our-services.php">Services</a>
									</li>
									<li><a class="text-decoration-none text-white ms-2"
											href="<?= BASE_URL ?>faq.php/">FAQ</a></li>
									<li><a class="text-decoration-none text-white ms-2"
											href="<?= BASE_URL ?>contact.php/">Contact</a>
									</li>
									<li>
										<a class="text-decoration-none text-white ms-2"
											href="<?= BASE_URL ?>portfolio/">
											Portfolio
										</a>
									</li>
									<li>
										<a class="text-decoration-none text-white ms-2"
											href="term-and-condition.php">
											Terms & Conditions
										</a>
									</li>
									<li>
										<a class="text-decoration-none text-white ms-2"
											href="privacy-policy.php">
											Privacy Policy
										</a>
									</li>
								</ul>
							</div>
						</div>
					</div>
					<div class="col-lg-3  col-md-6">
						<div class="inv-footer-widget">
							<div class="menu-widge">
								<div class="widget-title">
									<span>Clean & Flexible</span>
									<h3>Our Services</h3>
								</div>
								<ul class="ul_li_block text-white">
									<?php
									$services = get_product();
									foreach ($services as $serv) {
										?>
										<li>
											<a class="text-decoration-none text-white ms-2"
												href="<?= BASE_URL ?>service-details/<?= $serv['slug_url'] ?>"><?= $serv['pro_name'] ?></a>
										</li>
									<?php } ?>

								</ul>
							</div>
						</div>
					</div>
					<div class="col-lg-3  col-md-6">
						<div class="inv-footer-widget">
							<div class="instagram-widget">
								<div class="widget-title">
									<span>Clean & Flexible</span>
									<h3>Instagram</h3>
								</div>
								<div class="instagram-feed ul-li">
									<ul class="widget-gallery list-unstyled">
										<li>
											<a class="popup-image" href="<?= BASE_URL ?>assets/img/gallery/g1.jpg"><img
													src="<?= BASE_URL ?>assets/img/gallery/g1.jpg" alt=""></a>
										</li>
										<li>
											<a class="popup-image" href="<?= BASE_URL ?>assets/img/gallery/g2.html"><img
													src="<?= BASE_URL ?>assets/img/gallery/g2.jpg" alt=""></a>
										</li>
										<li>
											<a class="popup-image" href="<?= BASE_URL ?>assets/img/gallery/g3.html"><img
													src="<?= BASE_URL ?>assets/img/gallery/g3.jpg" alt=""></a>
										</li>
										<li>
											<a class="popup-image" href="<?= BASE_URL ?>assets/img/gallery/g4.html"><img
													src="<?= BASE_URL ?>assets/img/gallery/g4.jpg" alt=""></a>
										</li>
										<li>
											<a class="popup-image" href="<?= BASE_URL ?>assets/img/gallery/g5.html"><img
													src="<?= BASE_URL ?>assets/img/gallery/g5.jpg" alt=""></a>
										</li>
										<li>
											<a class="popup-image" href="<?= BASE_URL ?>assets/img/gallery/g6.html"><img
													src="<?= BASE_URL ?>assets/img/gallery/g6.jpg" alt=""></a>
										</li>
									</ul>
									<span class="insta_tag"><a href="#">@business <i
												class="fa-solid fa-arrow-right"></i></a></span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="inv-footer-copyright text-center">
		<p>Designed & Developed by <a href="<?= BASE_URL ?>">Digital Web Trackers</a></p>
	</div>
</footer>
<!-- End of Footer  section
	============================================= -->

</div>


<style>
	/* Floating container */
	.floating-icons {
		position: fixed;
		bottom: 60px;
		right: 20px;
		z-index: 9999;
		display: flex;
		flex-direction: column;
		gap: 12px;
	}

	/* Common button style */
	.float-btn {
		width: 55px;
		height: 55px;
		border-radius: 50%;
		color: #fff;
		font-size: 26px;
		display: flex;
		align-items: center;
		justify-content: center;
		text-decoration: none;
		box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
		transition: transform 0.3s ease, box-shadow 0.3s ease;
	}

	/* Hover effect */
	.float-btn:hover {
		transform: scale(1.1);
		box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
	}

	/* WhatsApp */
	.whatsapp {
		background: #25D366;
	}

	/* Call */
	.call {
		background: #e53935;
	}
</style>
<!-- Floating Action Buttons -->
<div class="floating-icons">
	<!-- WhatsApp -->
	<a href="https://wa.me/91<?= $contact['phone'] ?>" target="_blank" class="float-btn whatsapp"
		title="Chat on WhatsApp">
		<i class="fab fa-whatsapp"></i>
	</a>

	<!-- Call -->
	<a href="tel:+91<?= $contact['wp_number'] ?>" class="float-btn call" title="Call Now">
		<i class="fas fa-phone-alt"></i>
	</a>
</div>

<!-- jQuery -->
<script src="<?= BASE_URL ?>assets/js/jquery-3.5.1.min.js"></script>

<!-- Bootstrap -->
<script src="<?= BASE_URL ?>assets/js/bootstrap.bundle.min.js"></script>

<!-- MeanMenu (MISSING – MUST ADD) -->
<!--<script src="https://cdnjs.cloudflare.com/ajax/libs/jQuery.meanmenu/2.0.8/jquery.meanmenu.min.js"></script>-->
<script src="https://cdn.jsdelivr.net/npm/jquery-meanmenu@2.0.8/jquery.meanmenu.min.js"></script>


<!-- Other plugins -->
<script src="<?= BASE_URL ?>assets/js/swiper.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/wow.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/appear.js"></script>
<script src="<?= BASE_URL ?>assets/js/jquery.magnific-popup.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/countdown.js"></script>
<script src="<?= BASE_URL ?>assets/js/odometer.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/sticky-header.js"></script>
<script src="<?= BASE_URL ?>assets/js/metisMenu.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/jqueryui.js"></script>
<script src="<?= BASE_URL ?>assets/js/touchspin.js"></script>
<script src="<?= BASE_URL ?>assets/js/parallax-scroll.js"></script>
<script src="<?= BASE_URL ?>assets/js/jarallax.js"></script>
<script src="<?= BASE_URL ?>assets/js/gsap.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/scroll-trigger.js"></script>
<script src="<?= BASE_URL ?>assets/js/split-text.js"></script>
<script src="<?= BASE_URL ?>assets/js/cursor.js"></script>
<script src="<?= BASE_URL ?>assets/js/isotope.pkgd.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/imagesloaded.pkgd.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/tilt.jquery.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/twin.js"></script>
<script src="<?= BASE_URL ?>assets/js/rbtools.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/rs6.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/rev-slider.js"></script>

<!-- Main JS (LAST) -->
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
<script src="<?= BASE_URL ?>assets/js/custom.js"></script>

<script>
	/// Sidebar toggle (desktop / mobile)
	const menuToggle = document.querySelector('.offcanvas-sidebar-btn');
	const slideBar = document.querySelector('.slide-bar');
	const bodyOverlay = document.querySelector('.body-overlay');

	if (menuToggle && slideBar && bodyOverlay) {
		menuToggle.addEventListener('click', function () {
			slideBar.classList.add('active');
			bodyOverlay.classList.add('active');
		});
	}

	// Close sidebar
	document.querySelectorAll('.tx-close, .body-overlay').forEach(el => {
		el.addEventListener('click', function () {
			slideBar?.classList.remove('active');
			bodyOverlay?.classList.remove('active');
		});
	});
</script>
<script>
	// Mobile Menu Toggle
	document.addEventListener('DOMContentLoaded', function () {
		const mobileMenuButtons = document.querySelectorAll('.open_mobile_menu');
		const mobileMenuWrap = document.querySelector('.mobile_menu_wrap');
		const mobileDropdowns = document.querySelectorAll('.mobile-main-navigation .dropdown > a');

		// Toggle mobile menu
		mobileMenuButtons.forEach(button => {
			button.addEventListener('click', function () {
				mobileMenuWrap.classList.toggle('active');
			});
		});

		// Handle dropdowns in mobile menu
		mobileDropdowns.forEach(dropdown => {
			dropdown.addEventListener('click', function (e) {
				if (window.innerWidth <= 991) {
					e.preventDefault();
					const parentLi = this.parentElement;
					parentLi.classList.toggle('active');
				}
			});
		});

		// Close mobile menu when clicking outside
		document.addEventListener('click', function (e) {
			if (mobileMenuWrap.classList.contains('active') &&
				!e.target.closest('.mobile_menu_content') &&
				!e.target.closest('.mobile_menu_button')) {
				mobileMenuWrap.classList.remove('active');
			}
		});

		// Handle window resize
		window.addEventListener('resize', function () {
			if (window.innerWidth > 991) {
				mobileMenuWrap.classList.remove('active');
				// Reset mobile dropdowns
				document.querySelectorAll('.mobile-main-navigation .dropdown').forEach(item => {
					item.classList.remove('active');
				});
			}
		});
	});
</script>