<style>
    @media screen and (max-width: 1450px) {
    .header-style-four .tx-main-navigation-area li {
        margin-right: 45px;
    }
}
</style>
<?php
include_once(__DIR__ . "/../conn/config.php");
include_once(__DIR__ . "/../util/function.php");
?>
<header id="tx-header-area" class="site-header header-style-four inv-header-section">
    <div class="tx-header-content d-flex align-items-center position-relative">
        <div class="brand-logo">
            <a href="<?= BASE_URL ?>">
                <img src="<?= BASE_URL ?>assets/img/logo/dwt-logo1.png" class="logo-dwt" alt="Digital Web Trackers">
            </a>
        </div>
        <div class="tx-header-top-navigation">
            <div class="tx-header-top d-flex justify-content-between align-items-center">
                <div class="top-info ul-li">
                    <ul>
                        <li><i class="fa-solid fa-location-dot"></i> <?= $contact['address'] ?></li>
                    </ul>
                </div>
                <div class="top-info-social d-flex align-items-center">
                    <div class="top-info ul-li">
                        <ul>
                            <li>
                                <a href="<?= BASE_URL ?>payment/" class="text-light">
                                    <i class="fa-solid fa-building-columns"></i>
                                    Pay Online
                                </a>
                            </li>
                            <li><i class="fa-solid fa-envelope"></i> <?= $contact['email'] ?></li>
                            <!--<li><i class="fa-regular fa-clock"></i> Mon - Sat: 10:00 am - 6:30 pm</li>-->
                        </ul>
                    </div>
                    <div class="top-social">
                        <a href="<?= $contact['facebook'] ?>"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?= $contact['instagram'] ?>"><i class="fab fa-instagram"></i></a>
                        <a href="<?= $contact['twitter'] ?>"><i class="fab fa-twitter"></i></a>
                        <a href="<?= $contact['linkdin'] ?>"><i class="fa-brands fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
            <div class="tx-header-menu-navigation-cta-btn px-0 justify-content-around d-flex align-items-center ">
                <div class="tx-header-menu-navigation ">
                    <nav class="tx-main-navigation-area  clearfix ul-li">
                        <ul>
                            <li><a href="<?= BASE_URL ?>"><span>Home</span></a></li>
                            <li class="dropdown relative">
                                <a href="<?= BASE_URL ?>about/"><span>About</span></a>
                                <ul class="dropdown-menu">
                                    <li><a href="<?= BASE_URL ?>about/"><span>About</span></a></li>
                                    <li><a href="<?= BASE_URL ?>term-and-condition.php"><span>Term &
                                                Conditions</span></a>
                                    </li>
                                    <li><a href="<?= BASE_URL ?>privacy-policy.php"><span>Privacy & policy</span></a>
                                    </li>
                                    <li><a href="<?= BASE_URL ?>payment/"><span>Payment</span></a></li>
                                    <li class="dropdown absolute">
                                        <a href="<?= BASE_URL ?>career.php"><span>Career</span></a>
                                        <ul class="dropdown-menu">
                                            <li><a href="<?= BASE_URL ?>career-single.php"><span>Career
                                                        Details</span></a>
                                            </li>
                                            <li><a href="<?= BASE_URL ?>job-apply.php"><span>Job Apply</span></a></li>
                                        </ul>
                                    </li>
                                    <li><a href="<?= BASE_URL ?>faq.php"><span>FAQ</span></a></li>
                                    <li><a href="<?= BASE_URL ?>why-choose-us.php"><span>Why Choose Us</span></a></li>
                                    <!-- <li><a href="<?= BASE_URL ?>coming-soon.html"><span>Coming Soon</span></a></li>
                                    <li><a href="<?= BASE_URL ?>404.html"><span>404</span></a></li> -->
                                </ul>
                            </li>
                            <li class="dropdown">
                                <a href="<?= BASE_URL ?>our-services.php"><span>Services</span></a>
                                <ul class="dropdown-menu">
                                    <?php
                                    $services = get_product();
                                    foreach ($services as $serv) {
                                        ?>
                                        <li><a
                                                href="<?= BASE_URL ?>service-details/<?= $serv['slug_url'] ?>"><span><?= $serv['pro_name'] ?></span></a>
                                        </li>
                                    <?php } ?>
                                </ul>
                            </li>
                            <li class="dropdown">
                                <a href="<?= BASE_URL ?>portfolio/"><span>Portfolio</span></a>
                                
                            </li>
                           
                            <li><a href="<?= BASE_URL ?>contact.php/"><span>Contact</span></a></li>
                        </ul>
                    </nav>
                </div>
                <div class="tx-header-cart-cta-btn d-flex align-items-center ">
                    <div class="tx-header-cart-search d-flex align-items-center justify-content-between px-0">
                       

                    </div>

                    <div class="header__bar text-center ms-4">
                    </div>

                    <div class="tx-header-cta d-flex align-items-center">
                        <div class="inner-icon d-flex align-items-center justify-content-center">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="inner-text">
                            <span>Call Anytime</span>
                            <b><a href="tel:+91-<?= $contact['phone'] ?>" class="text-decoration-none text-white">+91
                                    <?= $contact['phone'] ?></a></b>
                        </div>
                    </div>
                    <div class="tx-header-cta-btn text-uppercase">
                        <a href="<?= BASE_URL ?>contact.php/">consulting now</a>
                    </div>
                </div>
                <a class="offcanvas-sidebar-btn ms-4 d-flex d-lg-none" href="javascript:void(0);"><i
                        class="fa-solid fa-bars"></i></a>
            </div>
        </div>
        <div class="mobile_menu position-relative">
            <div class="mobile_menu_button open_mobile_menu">
                <i class="fa-solid fa-phone"></i>
            </div>
            <div class="mobile_menu_wrap">
                <div class="mobile_menu_overlay open_mobile_menu"></div>
                <div class="mobile_menu_content">
                    <div class="mobile_menu_close open_mobile_menu">
                        <i class="fal fa-times"></i>
                    </div>
                    <div class="m-brand-logo">
                        <a href="<?= BASE_URL ?>"><img src="<?= BASE_URL ?>assets/img/logo/logo-5.png" alt=""></a>
                    </div>
                    <nav class="mobile-main-navigation  clearfix ul-li">
                        <ul class="nav navbar-nav clearfix">
                            <li class="dropdown active"><a href="<?= BASE_URL ?>"><span>Home</span></a>
                            </li>
                            <li class="dropdown">
                                <a href="#"><span>Pages</span></a>
                                <ul class="dropdown-menu">
                                    <li class="dropdown-item"><a href="<?= BASE_URL ?>about/"><span>About</span></a>
                                    </li>
                                    <li class="dropdown">
                                        <a href="<?= BASE_URL ?>portfolio/"><span>Portfolio</span></a>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a href="<?= BASE_URL ?>portfolio/">
                                                    <span>Portfolio</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a href="<?= BASE_URL ?>portfolio-single/">
                                                    <span>Portfolio Details</span>
                                                </a>
                                            </li>
                                        </ul>
                                    </li>
                                    <li class="dropdown">
                                        <a href="<?= BASE_URL ?>team/"><span>Team</span></a>
                                        <ul class="dropdown-menu">
                                            <li><a href="<?= BASE_URL ?>team/"><span>Team</span></a></li>
                                            <li><a href="<?= BASE_URL ?>team-single"><span>Team Details</span></a></li>
                                        </ul>
                                    </li>
                                    <li><a href="testimonial.html"><span>Testimonial</span></a></li>
                                    <li><a href="pricing.html"><span>Pricing</span></a></li>
                                    <li class="dropdown">
                                        <a href="career.html"><span>Career</span></a>
                                        <ul class="dropdown-menu">
                                            <li><a href="career.html"><span>Career</span></a></li>
                                            <li><a href="career-single.html"><span>Career Details</span></a>
                                            </li>
                                            <li><a href="job-apply.html"><span>Job Apply</span></a></li>
                                        </ul>
                                    </li>
                                    <li><a href="faq.html"><span>FAQ</span></a></li>
                                    <li><a href="why-choose-us.php"><span>Why Choose Us</span></a></li>
                                    <li><a href="coming-soon.html"><span>Coming Soon</span></a></li>
                                    <li><a href="404.html"><span>404</span></a></li>
                                </ul>
                            </li>
                            <li class="dropdown">
                                <a href="services.html"><span>Services</span></a>
                                <ul class="dropdown-menu">
                                    <li><a href="services.html"><span>Services</span></a></li>
                                    <li><a href="service-single.html"><span>Service Single</span></a></li>
                                </ul>
                            </li>
                            <li class="dropdown">
                                <a href="shop.html"><span>Shop</span></a>
                                <ul class="dropdown-menu">
                                    <li><a href="shop.html"><span>Shop</span></a></li>
                                    <li><a href="shop-single.html"><span>Shop Details</span></a></li>
                                    <li><a href="account.html"><span>Account</span></a></li>
                                </ul>
                            </li>
                            <li class="dropdown">
                                <a href="blog.php"><span>Blog</span></a>
                                <ul class="dropdown-menu">
                                    <li><a href="blog.php"><span>Blog</span></a></li>
                                    <li><a href="blog-single.php"><span>Blog Details</span></a></li>
                                </ul>
                            </li>
                            <li><a href="contactus.php"><span>Contact</span></a></li>
                        </ul>
                    </nav>
                    <div class="inv-btn text-center text-uppercase">
                        <a href="#">Consulting Now</a>
                    </div>
                </div>
            </div>
            <!-- /Mobile-Menu -->
        </div>
    </div>
</header>
<aside>
    <!-- sidebar-info start -->
    <div class="offcanvas-sidebar">
        <div class="sidebar-menu-close">
            <a class="tx-close" href="javascript:void(0);"></a>
        </div>
        <div class="sidebar-logo mb-30">
            <a href="index.html">
                <img src="assets/img/logo/dwt-white-logo.png" class="footer-logo" alt="logo">
            </a>
        </div>
        <div class="sidebar-content mb-40">
            <p>We have expertise in providing professional services and solutions in the areas of IT Services &
                Technology services.</p>
        </div>
        <ul class="sidebar-menu list-unstyled px-3">
            <li><a href="about.php" class="fs-5 fs-md-4">About</a></li>
            <li><a href="services.html" class="fs-5 fs-md-4">Services</a></li>
            <li><a href="portfolio.html" class="fs-5 fs-md-4">Projects</a></li>
            <li><a href="blog.php" class="fs-5 fs-md-4">Blog</a></li>
            <li><a href="contactus.php" class="fs-5 fs-md-4">Contact</a></li>
        </ul>
        <div class="ul_li mt-50">
            <div class="s-content-wrap d-flex">
                <div class="ct-title col-auto">Call us:</div>
                <div class="s-content-wrap col">
                    <div class="ct-item-wrap row">
                        <div class="ct-item col-auto ">
                            <span class="item-content"><a href="tel:+919667676139" class="tel text-white">+91
                                    9667676139</a></span>
                        </div>
                        <div class="ct-item col-auto "> <span class="item-content"><a
                                    href="mailto:support@gmail.com">info@digitalwebtrackers.com</a></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sidebar-socials-wrap mt-30"> <a class="social-item" href="https://facebook.com"
                target="_blank">Facebook</a><a class="social-item" href="https://www.behance.net/"
                target="_blank">Behance</a><a class="social-item" href="#" target="_blank">Telegram</a><a
                class="social-item" href="https://dribbble.com/" target="_blank">Dribbble</a></div>
    </div>
    <!-- sidebar-info end -->

    <!-- side-mobile-menu start -->
    <div class="slide-bar">
        <div class="close-mobile-menu">
            <a class="tx-close" href="javascript:void(0);"></a>
        </div>
        <nav class="side-mobile-menu">
            <div class="header-mobile-search">
                <form role="search" method="get" action="#">
                    <input type="text" placeholder="Search Keywords">
                    <button type="submit"><i class="ti-search"></i></button>
                </form>
            </div>
            <ul id="mobile-menu-active">
                <li class="dropdown"><a href="<?php BASE_URL ?>"><span>Home</span></a>
                    <ul class="sub-menu">
                        <li class="active"><a href="index.html"><span>Home One</span></a></li>
                        <li><a href="home-2.html"><span>Home Two</span></a></li>
                        <li><a href="home-3.html"><span>Home Three</span></a></li>
                    </ul>
                </li>
                <li class="dropdown">
                    <a href="about.php"><span>About</span></a>
                    <ul class="sub-menu">
                        <li><a href="about.php"><span>About</span></a></li>
                        <li class="dropdown">
                            <a href="portfolio.html"><span>Portfolio</span></a>
                            <ul class="sub-menu">
                                <li><a href="portfolio.html"><span>Portfolio</span></a></li>
                                <li><a href="portfolio-single.html"><span>Portfolio Details</span></a></li>
                            </ul>
                        </li>
                        <li class="dropdown">
                            <a href="team.html"><span>Team</span></a>
                            <ul class="sub-menu">
                                <li><a href="team.html"><span>Team</span></a></li>
                                <li><a href="team-single.html"><span>Team Details</span></a></li>
                            </ul>
                        </li>
                        <li><a href="testimonial.html"><span>Testimonial</span></a></li>
                        <li><a href="pricing.html"><span>Pricing</span></a></li>
                        <li class="dropdown">
                            <a href="career.html"><span>Career</span></a>
                            <ul class="sub-menu">
                                <li><a href="career.html"><span>Career</span></a></li>
                                <li><a href="career-single.html"><span>Career Details</span></a></li>
                                <li><a href="job-apply.html"><span>Job Apply</span></a></li>
                            </ul>
                        </li>
                        <li><a href="faq.html"><span>FAQ</span></a></li>
                        <li><a href="why-choose-us.php"><span>Why Choose Us</span></a></li>
                        <li><a href="coming-soon.html"><span>Coming Soon</span></a></li>
                        <li><a href="404.html"><span>404</span></a></li>
                    </ul>
                </li>
                <li class="dropdown">
                    <a href="our-services.php"><span>Services</span></a>
                    <ul class="sub-menu">
                        <li><a href="services.html"><span>Services</span></a></li>
                        <li><a href="service-single.html"><span>Service Single</span></a></li>
                    </ul>
                </li>

                <li class="dropdown">
                    <a href="shop.html"><span>Shop</span></a>
                    <ul class="sub-menu">
                        <li><a href="shop.html"><span>Shop</span></a></li>
                        <li><a href="shop-single.html"><span>Shop Details</span></a></li>
                        <li><a href="account.html"><span>Account</span></a></li>
                    </ul>
                </li>


                <li class="dropdown">
                    <a href="blog.php"><span>Blog</span></a>
                    <ul class="sub-menu">
                        <li><a href="blog.php"><span>Blog</span></a></li>
                        <li><a href="blog-single.php"><span>Blog Details</span></a></li>
                    </ul>
                </li>
                <li><a href="contact.php"><span>Contact</span></a></li>
            </ul>
        </nav>
    </div>
    <!-- side-mobile-menu end -->
</aside>