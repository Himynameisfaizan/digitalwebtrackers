<?php
include_once(__DIR__ . "/../conn/config.php");

// get category 
function get_category($limit)
{
    global $conn;

    $sql = "SELECT * FROM `categories` WHERE status = 1 limit $limit";
    $res = mysqli_query($conn, $sql);

    $categories = [];

    if ($res && mysqli_num_rows($res) > 0) {
        while ($row = mysqli_fetch_assoc($res)) {
            $categories[] = $row;
        }
    }

    return $categories;
}

function reverse_get_category($limit)
{
    global $conn;

    $sql = "SELECT * FROM `categories` WHERE status = 1 order by id desc limit $limit";
    $res = mysqli_query($conn, $sql);

    $categories = [];

    if ($res && mysqli_num_rows($res) > 0) {
        while ($row = mysqli_fetch_assoc($res)) {
            $categories[] = $row;
        }
    }

    return $categories;
}

// get abouts 
function fetch_about()
{
    global $conn;

    // Fetch all about sections ordered by section_order
    $sql = "SELECT * FROM `about_sections` ORDER BY `section_order` ASC";
    $sql_query = $conn->query($sql);

    if ($sql_query && $sql_query->num_rows > 0) {
        $sections = [];
        while ($row = $sql_query->fetch_assoc()) {
            $sections[] = [
                'title' => $row['title'] ?? '',
                'content' => $row['content'] ?? '',
                'image' => $row['image_url'] ?? '',
                'order' => $row['section_order'] ?? 0
            ];
        }
        return $sections;
    } else {
        // Return a default section if no records found
        return [
            [
                'title' => 'About Us',
                'content' => 'No about us sections found. Please add some content in the admin panel.',
                'image' => '',
                'order' => 1
            ]
        ];
    }
}

// logo 
function get_header_logo()
{
    global $conn;

    $sql_logo = "SELECT * FROM `logos` where `location` = 'header' order by id desc limit 1";
    $re_logo = mysqli_query($conn, $sql_logo);
    if (mysqli_num_rows($re_logo)) {
        $row = mysqli_fetch_assoc($re_logo);

        return "admin/uploads/" . $row['logo_path'];
    }
}

function get_mobile_logo()
{
    global $conn;

    $sql_logo = "SELECT * FROM `logos` where `location` = 'mobile' order by id desc limit 1";
    $re_logo = mysqli_query($conn, $sql_logo);
    if (mysqli_num_rows($re_logo)) {
        $row = mysqli_fetch_assoc($re_logo);

        return "admin/uploads/" . $row['logo_path'];
    }
}

function get_header_logo_statick()
{
    global $conn;

    $sql_logo = "SELECT * FROM `logos` where `location` = 'email' order by id desc limit 1";
    $re_logo = mysqli_query($conn, $sql_logo);
    if (mysqli_num_rows($re_logo)) {
        $row = mysqli_fetch_assoc($re_logo);

        return "admin/uploads/" . $row['logo_path'];
    }
}


function get_footer_logo()
{
    global $conn;

    $sql_logo = "SELECT * FROM `logos` where `location` = 'footer' order by id desc limit 1";
    $re_logo = mysqli_query($conn, $sql_logo);
    if (mysqli_num_rows($re_logo)) {
        $row = mysqli_fetch_assoc($re_logo);

        return "admin/uploads/" . $row['logo_path'];
    }
}
// logo end 


// fetch banners 
function fetch_banner()
{
    global $conn;
    $banners = [];

    // 1. Prepare the SQL template with a placeholder (?)
    $stmt = $conn->prepare("SELECT * FROM `banners` WHERE status = 0");

    if ($stmt) {
        // 2. Bind the variable to the placeholder ("i" for integer)

        // 3. Execute the query
        $stmt->execute();

        // 4. Get the result
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $banners[] = $row;
        }
        $stmt->close();
    }
    return $banners;
}

// get contact us page 
function get_contact()
{
    global $conn;

    if (!$conn || !$conn->ping()) {
        // Connection is not available or already closed
        return null;
    }

    $query = "SELECT * FROM `contacts` LIMIT 1";
    $sql_query = $conn->query($query);

    if ($sql_query && $sql_query->num_rows > 0) {
        $result = $sql_query->fetch_assoc();

        return [
            'phone' => $result['phone'] ?? '',
            'wp_number' => $result['wp_number'] ?? '',
            'telephone' => $result['telephone'] ?? '',
            'address' => $result['address'] ?? '',
            'address2' => $result['address2'] ?? '',
            'email' => $result['email'] ?? '',
            'contact_email' => $result['contact_email'] ?? '',
            'facebook' => $result['facebook'] ?? '',
            'instagram' => $result['instagram'] ?? '',
            'twitter' => $result['twitter'] ?? '',
            'linkdin' => $result['linkdin'] ?? '',
            'map' => $result['map'] ?? ''
        ];
    }

    return null; // Or return [] if you prefer
}


// get gallery images 
function get_gallery()
{
    global $conn;

    $sql = "SELECT * FROM `gallery`";
    $sql_query = $conn->query($sql);

    $images = [];

    if ($sql_query && $sql_query->num_rows > 0) {
        while ($result = $sql_query->fetch_assoc()) {
            $images[] = "admin/" . ($result['image_path'] ?? '');
        }
    }

    return $images; // returns an empty array if no records
}


// get products for home page
function get_product()
{
    global $conn;
    $products = [];

    // Prepare the SQL statement with a placeholder (?)
    $stmt = $conn->prepare("SELECT * FROM `products` WHERE status = 1");

    if ($stmt) {
        // Bind the variable to the placeholder ("i" for integer)

        // Execute the query
        $stmt->execute();

        // Get the result
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    return $products;
}
function get_sub_category($parent_id)
{
    global $conn;
    $sub_category = [];

    // Use prepared statement to prevent SQL injection
    $sql = "SELECT * FROM `sub_categories` where parent_id = $parent_id";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        // Log error or handle it appropriately
        error_log("Database error: " . mysqli_error($conn));
        return $sub_category; // Return empty array on error
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $sub_category[] = $row;
    }

    return $sub_category;
}

// fetch sub category with category slug  referece
function get_sub_category_with_category_slug()
{
    global $conn;
    $sub_category = [];

    if (!isset($_GET['alias'])) {
        header("Location: index.php");
        exit();
    }

    $alias = mysqli_real_escape_string($conn, $_GET['alias']);
    $category = "SELECT cate_id FROM `categories` where `slug_url` = '$alias'";
    $cate_res = mysqli_query($conn, $category);
    $cate_row = mysqli_fetch_assoc($cate_res);

    $cate_id = $cate_row['cate_id'];

    // Use prepared statement to prevent SQL injection
    $sql = "SELECT * FROM `sub_categories` where parent_id = $cate_id";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        // Log error or handle it appropriately
        error_log("Database error: " . mysqli_error($conn));
        return $sub_category; // Return empty array on error
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $sub_category[] = $row;
    }

    return $sub_category;
}

// fetching trending product 
function get_home_product()
{
    global $conn;

    $sql = "SELECT * FROM `products` where `trending` = 1 order by rand() limit 6";
    $res = mysqli_query($conn, $sql);


    if (!$res) {
        header("Location: 500.php");
        exit();
    }

    $trendingProducts = []; // ✅ Initialize the array before using
    while ($row = mysqli_fetch_assoc($res)) {
        $trendingProducts[] = $row;
    }

    return $trendingProducts; // ✅ Return the result
}

// blog fetch for home page 
function get_blog_home()
{
    global $conn;

    $sql_blog = "SELECT * FROM `blogs` limit 3";
    $res_blog = mysqli_query($conn, $sql_blog);

    if (!$res_blog) {
        header("Location: 500.php"); // ✅ Remove spaces around colon
        exit(); // ✅ Always add exit after header redirect
    }

    $blog = []; // ✅ Initialize the array before using
    while ($row = mysqli_fetch_assoc($res_blog)) {
        $blog[] = $row;
    }

    return $blog; // ✅ Return the result
}


// blog fetch for blog page 
function get_blog($limit)
{
    global $conn;

    $sql_blog = "SELECT * FROM `blogs` limit $limit ";
    $res_blog = mysqli_query($conn, $sql_blog);

    if (!$res_blog) {
        header("Location: 500.php"); // ✅ Remove spaces around colon
        exit(); // ✅ Always add exit after header redirect
    }

    $blog = []; // ✅ Initialize the array before using
    while ($row = mysqli_fetch_assoc($res_blog)) {
        $blog[] = $row;
    }

    return $blog; // ✅ Return the result
}

// blog details fetch 
function fetch_blog_detail()
{
    global $conn;
    global $site;

    if (!isset($_GET['alias'])) {
        header("Location: index.php");
        exit();
    }

    $alias = mysqli_real_escape_string($conn, $_GET['alias']);
    // $blog_slug = mysqli_real_escape_string($conn, $slug);
    // die($slug);

    $sql_blog = "SELECT * FROM `blogs` WHERE `slug_url` = '$alias' LIMIT 1";
    $res_blog = mysqli_query($conn, $sql_blog);

    if (!$res_blog) {
        header("Location: 500.php");
        exit();
    }

    $blog_det = mysqli_fetch_assoc($res_blog);

    if (!$blog_det) {
        header("Location: " . $site . "404.php");
        exit();
    }

    return $blog_det;
}

// product page fetch product 
function fetch_product_page()
{
    global $conn;

    if (!isset($_GET['alias'])) {
        header("Location: index.php");
        exit();
    }

    $alias = $_GET['alias'];

    // Use prepared statement for security
    $stmt = $conn->prepare("
        SELECT 
            sc.cate_id AS sub_cate_id,
            sc.categories AS sub_cat_name,
            sc.meta_title,
            sc.meta_key,
            sc.meta_desc,
            p.*
        FROM sub_categories AS sc
        LEFT JOIN products AS p 
            ON sc.cate_id = p.pro_sub_cate
        WHERE sc.slug_url = ?
    ");

    $stmt->bind_param("s", $alias);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        header("Location: 404.php");
        exit();
    }

    // Fetch all products for that subcategory
    $data = [];
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }

    // Store meta and subcategory data in session (optional)
    $_SESSION['sub_cat_name'] = $data[0]['sub_cat_name'];
    $_SESSION['meta_title'] = $data[0]['meta_title'];
    $_SESSION['meta_key'] = $data[0]['meta_key'];
    $_SESSION['meta_desc'] = $data[0]['meta_desc'];

    $stmt->close();

    return $data;
}

function fetch_product_details()
{
    global $conn;

    if (!isset($_GET['alias']) || empty($_GET['alias'])) {
        die("Invalid product URL. Alias parameter is missing.");
    }

    $alias = mysqli_real_escape_string($conn, $_GET['alias']);

    $sql = "SELECT * FROM `products` WHERE `slug_url` = '$alias' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($result && $row = mysqli_fetch_assoc($result)) {
        return [
            'pro_id' => $row['pro_id'] ?? '',
            'pro_name' => $row['pro_name'] ?? '',
            'short_desc' => $row['short_desc'] ?? '',
            'description' => $row['description'] ?? '',
            'pro_sub_cate' => $row['pro_sub_cate'] ?? '',
            'pro_img' => $row['pro_img'] ?? 'image/product-not-found.gif',
            'slug_url' => $row['slug_url'] ?? '',
            'mrp' => $row['mrp'] ?? '00',
            'selling_price' => $row['selling_price'] ?? '00',
            'meta_title' => $row['meta_title'] ?? '',
            'meta_desc' => $row['meta_desc'] ?? '',
            'meta_key' => $row['meta_key'] ?? ''
        ];
    } else {
        // If product not found, return default values
        return [
            'pro_name' => 'No Product Available',
            'short_desc' => '',
            'description' => '',
            'pro_sub_cate' => '',
            'pro_img' => 'image/product-not-found.gif',
            'slug_url' => '',
            'meta_title' => 'Product Not Found',
            'meta_desc' => '',
            'meta_key' => ''
        ];
    }
}

function fetch_product_images($pro_id)
{
    global $conn;
    $pro_id = $pro_id ?? 0;
    $images = []; // Initialize the array

    // Use a prepared statement to prevent SQL injection:cite[4]
    $sql = "SELECT * FROM `product_images` WHERE `product_id` = ?";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $pro_id); // "i" for integer
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        // Fetch all the image paths
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $images[] = $row['image_path'];
            }
        }
        mysqli_stmt_close($stmt);
    }
    return $images; // Return the array:cite[8]
}

// footer product 
function footer_product()
{
    global $conn;

    $sql_foot = "SELECT * FROM `products` limit 8";
    $res_foot = mysqli_query($conn, $sql_foot);

    $product = [];

    if (!$res_foot) {
        header('Location: 500.php');
    }
    while ($row = mysqli_fetch_assoc($res_foot)) {
        if (!$row) {
            header("Location: 404.php");
        } else {
            $product[] = $row;
        }
    }
    return $product;
}

function testimonial()
{
    global $conn;

    $test = [];
    $sql_test = "SELECT * FROM `testimonials`";

    try {
        // Execute query
        $res_test = mysqli_query($conn, $sql_test);

        if (!$res_test) {
            throw new Exception("Database query failed");
        }

        // Fetch all results
        while ($row = mysqli_fetch_assoc($res_test)) {
            $test[] = $row;
        }

        // Check if any results were found
        if (empty($test)) {
            http_response_code(404);
            header('Location: 404.php');
            exit;
        }

    } catch (Exception $e) {
        // Log the actual error for administration
        error_log("Database error: " . $e->getMessage());

        // Show generic error to user
        http_response_code(500);
        header('Location: 500.php');
        exit;
    }

    return $test;
}
// faqs 

function faq_home()
{
    global $conn;

    $sql_test = "SELECT * FROM `faqs` WHERE `page_name` = 'home' AND `status` = 1";
    $res_test = mysqli_query($conn, $sql_test);

    $test = [];

    if (!$res_test) {
        header('Location: 500.php');
    } else {
        while ($row = mysqli_fetch_assoc($res_test)) {
            if (!$row) {
                header('Location: 404.php');
            } else {
                $test[] = $row;
            }
        }
    }
    return $test;
}

function faq_courses()
{
    global $conn;

    $sql_test = "SELECT * FROM `faqs` WHERE `page_name` = 'courses' AND `status` = 1";
    $res_test = mysqli_query($conn, $sql_test);

    $test = [];

    if (!$res_test) {
        header('Location: 500.php');
    } else {
        while ($row = mysqli_fetch_assoc($res_test)) {
            if (!$row) {
                header('Location: 404.php');
            } else {
                $test[] = $row;
            }
        }
    }
    return $test;
}



function faq_course_details()
{
    global $conn;

    $sql_test = "SELECT * FROM `faqs` WHERE `page_name` = 'course-details' AND `status` = 1";
    $res_test = mysqli_query($conn, $sql_test);

    $test = [];

    if (!$res_test) {
        header('Location: 500.php');
    } else {
        while ($row = mysqli_fetch_assoc($res_test)) {
            if (!$row) {
                header('Location: 404.php');
            } else {
                $test[] = $row;
            }
        }
    }
    return $test;
}


// get best brand 
function get_best_brand()
{
    global $conn;

    $sql_brand = "SELECT * FROM `brands`";
    $res_brand = mysqli_query($conn, $sql_brand);

    $brand = [];

    if (!$res_brand) {
        header('Location: 500.php');
    } else {
        while ($row = mysqli_fetch_assoc($res_brand)) {
            if (!$row) {
                header('Location: 404.php');
            } else {
                $brand[] = $row;
            }
        }
    }
    return $brand;
}

function get_related_products($current_id, $category_id, $limit = 3)
{
    global $conn;

    $sql = "SELECT * FROM products 
            WHERE pro_sub_cate = ? 
            AND pro_id != ? 
            AND status = 1
            ORDER BY RAND() 
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $category_id, $current_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }

    return $products;
}

// get policies
// Your existing function
function get_policies($slug)
{
    global $conn;
    global $site;

    // Prevent SQL Injection
    $slug = mysqli_real_escape_string($conn, $slug);

    $sql_brand = "SELECT * FROM `policies` WHERE `slug` = '$slug' AND `is_active` = 1 LIMIT 1";
    $res_brand = mysqli_query($conn, $sql_brand);

    if (!$res_brand) {
        header('Location: 500.php');
        exit;
    }

    $row = mysqli_fetch_assoc($res_brand);

    if (!$row) {
        header('Location: ' . $site . '404.php');
        exit;
    }

    return $row; // return single record
}

// Add these new functions for policy management
function get_policy_categories()
{
    global $conn;

    $sql = "SELECT DISTINCT category FROM policies WHERE is_active = 1 ORDER BY category";
    $result = mysqli_query($conn, $sql);

    $categories = array();
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $categories[] = $row['category'];
        }
    }

    return $categories;
}

function get_policies_by_category($category, $limit = null)
{
    global $conn;

    $category = mysqli_real_escape_string($conn, $category);
    $sql = "SELECT id, title, slug, policy_code, version, effective_date, meta_description 
            FROM policies 
            WHERE category = '$category' AND is_active = 1 
            ORDER BY effective_date DESC";

    if ($limit) {
        $sql .= " LIMIT $limit";
    }

    $result = mysqli_query($conn, $sql);

    $policies = array();
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $policies[] = $row;
        }
    }

    return $policies;
}

function get_latest_policies($limit = 5)
{
    global $conn;

    $sql = "SELECT id, title, slug, category, effective_date 
            FROM policies 
            WHERE is_active = 1 
            ORDER BY effective_date DESC 
            LIMIT $limit";

    $result = mysqli_query($conn, $sql);

    $policies = array();
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $policies[] = $row;
        }
    }

    return $policies;
}

function get_all_policies_for_sidebar()
{
    global $conn;

    $sql = "SELECT category, GROUP_CONCAT(CONCAT(title, '||', slug) SEPARATOR ';;') as policy_items 
            FROM policies 
            WHERE is_active = 1 
            GROUP BY category 
            ORDER BY category";

    $result = mysqli_query($conn, $sql);

    $sidebar_data = array();
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $policies = array();
            $items = explode(';;', $row['policy_items']);
            foreach ($items as $item) {
                list($title, $slug) = explode('||', $item);
                $policies[] = array('title' => $title, 'slug' => $slug);
            }
            $sidebar_data[$row['category']] = $policies;
        }
    }

    return $sidebar_data;
}



// course page related products 
function related_course($id)
{
    global $conn;

    $sql_brand = "SELECT * FROM `products` where `pro_sub_cate` = $id";
    $res_brand = mysqli_query($conn, $sql_brand);

    $brand = [];

    if (!$res_brand) {
        header('Location: 500.php');
    } else {
        while ($row = mysqli_fetch_assoc($res_brand)) {
            if (!$row) {
                header('Location: 404.php');
            } else {
                $brand[] = $row;
            }
        }
    }
    return $brand;
}


// get course video on product detail page 
function get_course_video($ids)
{
    global $conn;

    // Validate input
    if (!is_numeric($ids)) {
        header('Location: 404.php');
        exit;
    }

    // Initialize empty array
    $lessons = [];

    // Use prepared statement to prevent SQL injection
    $sql = "SELECT * FROM `lessons` WHERE `course_id` = ?";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        header('Location: 500.php');
        exit;
    }

    mysqli_stmt_bind_param($stmt, "i", $ids);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        header('Location: 500.php');
        exit;
    }

    // Fetch all lessons
    while ($row = mysqli_fetch_assoc($result)) {
        $lessons[] = $row;
    }

    // If no lessons found, you might want to handle this case
    if (empty($lessons)) {
        // Either return empty array or redirect - depends on your requirements
        header('Location: 404.php');
        exit;
    }

    mysqli_stmt_close($stmt);
    return $lessons;
}


function course_detail_first_video($id)
{
    global $conn;

    $sql_brand = "SELECT * FROM `lessons` WHERE `course_id` = $id";
    $res_brand = mysqli_query($conn, $sql_brand);

    $brand = [];

    if (!$res_brand) {
        header('Location: 500.php');
        exit;
    }

    while ($row = mysqli_fetch_assoc($res_brand)) {
        $brand[] = $row;
    }

    return $brand; // returns all lessons for this course_id
}


function course_detail_related_video($id)
{
    global $conn;

    // Ensure id is integer
    $id = (int) $id;

    // Step 1: Get main product
    $sql = "SELECT * FROM `products` WHERE `id` = $id LIMIT 1";
    $res = mysqli_query($conn, $sql);

    if (!$res) {
        header('Location: 500.php');
        exit;
    }

    $row = mysqli_fetch_assoc($res);

    if (!$row) {
        header('Location: 404.php');
        exit;
    }

    // Step 2: Get sub category id
    $course_id = (int) $row['pro_sub_cate'];

    if (!$course_id) {
        echo "No Related Video Found !";
        return [];
    }

    // Step 3: Get all related products (same sub category)
    $sql = "SELECT id FROM `products` WHERE `pro_sub_cate` = $course_id";
    $res = mysqli_query($conn, $sql);

    if (!$res) {
        header('Location: 500.php');
        exit;
    }

    $allLessons = []; // store lessons of all related products
    while ($row = mysqli_fetch_assoc($res)) {
        $productId = $row['id'];

        // 👇 Call first function here
        $lessons = course_detail_first_video($productId);

        if (!empty($lessons)) {
            $allLessons[$productId] = $lessons;
        }
    }

    // Debug: print lessons
    // echo "<pre>";
    // print_r($allLessons);
    // echo "</pre>";

    return $allLessons; // returns all lessons grouped by product id
}




// set limit words 
function limit_words($string, $word_limit = 20)
{
    $words = explode(" ", $string);
    if (count($words) > $word_limit) {
        return implode(" ", array_slice($words, 0, $word_limit)) . "...";
    }
    return $string;
}


// get packages 
function get_packeages()
{
    global $conn;

    $sql = "SELECT * FROM `tbl_packages`";
    $res = mysqli_query($conn, $sql);

    $package = [];

    if (!$res) {
        header('Location: 500.php');
        exit;
    }

    while ($row = mysqli_fetch_assoc($res)) {
        $package[] = $row;
    }

    return $package; // returns all lessons for this course_id
}
