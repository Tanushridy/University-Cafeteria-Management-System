<?php include 'includes/head.php'; ?>

<body>
    <?php
    // Sample variables
    $cartCount = 3; // This would be dynamic in a real application
    ?>

    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="about-hero">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="hero-title">About Campus Dining Hub</h1>
                    <p class="hero-subtitle">Serving our campus community with passion and excellence since 2010</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Vision Section -->
    <section class="mission-vision">
        <div class="container">
            <div>
                <section class="section section-lg bg-gray-1">
                    <div class="container">
                        <div class="row row-50">
                            <div class="col-lg-12">
                                <h2>About Our Restaurant</h2>
                                <br><br>
                                <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor
                                    incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud
                                    exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>
                                <p>Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque
                                    laudantium, totam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi
                                    architecto beatae vitae dicta sunt explicabo. Nemo enim ipsam voluptatem quia
                                    voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur Lorem, ipsum dolor
                                    sit amet consectetur adipisicing elit. Pariatur eius iusto officia voluptate amet
                                    qui repellat incidunt rem? Sit ex adipisci alias, aspernatur obcaecati possimus ad
                                    assumenda labore ut omnis?</p>
                            </div>
                        </div>
                    </div>
                </section>


            </div>
        </div>
    </section>



    <!-- Core Values Section -->
    <section class="values-section">
        <div class="container">
            <h2 class="section-title">Our Core Values</h2>
            <div class="row mt-5">
                <div class="col-md-4 mb-4">
                    <div class="value-item">
                        <div class="value-icon">
                            <i class="fas fa-leaf"></i>
                        </div>
                        <h3 class="value-title">Sustainability</h3>
                        <p>We're committed to environmentally responsible practices in sourcing, preparing, and serving
                            our food.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="value-item">
                        <div class="value-icon">
                            <i class="fas fa-lightbulb"></i>
                        </div>
                        <h3 class="value-title">Innovation</h3>
                        <p>We constantly seek new ways to improve our food, service, and overall dining experience.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="value-item">
                        <div class="value-icon">
                            <i class="fas fa-balance-scale"></i>
                        </div>
                        <h3 class="value-title">Affordability</h3>
                        <p>We strive to provide nutritious, delicious food at prices that respect student budgets.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

  


    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <?php
    if (function_exists('include_all_js')) {
        include_all_js();
    }
    ?>
</body>

</html>