<?php
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/functions.php";

$msg = "";
$error = false;

if(isset($_POST['register'])){
    // Validate required fields
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $nid_number = trim($_POST['nid_number']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $degree = ($role === 'expert' && isset($_POST['degree'])) ? trim($_POST['degree']) : null;
    
    // Validate NID format (alphanumeric, 5-50 chars)
    if(empty($nid_number) || !preg_match('/^[a-zA-Z0-9]{5,50}$/', $nid_number)){
        $msg = "Invalid NID number. Use 5-50 alphanumeric characters.";
        $error = true;
    }
    // Check if NID already exists
    else if($conn->query("SELECT id FROM users WHERE nid_number='" . $conn->real_escape_string($nid_number) . "'")->num_rows > 0){
        $msg = "NID number already registered.";
        $error = true;
    }
    // Validate degree for expert role
    else if($role === 'expert' && empty($degree)){
        $msg = "Degree selection is required for Expert role.";
        $error = true;
    }
    // Validate certificate for expert role
    else if($role === 'expert' && empty($_FILES['certificate']['name'])){
        $msg = "Certificate upload is required for Expert role.";
        $error = true;
    }
    // Validate and upload profile image
    else if(empty($_FILES['profile_image']['name'])){
        $msg = "Profile image is required.";
        $error = true;
    }
    else {
        $file = $_FILES['profile_image'];
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if(!in_array($ext, $allowed)){
            $msg = "Only JPG, JPEG, PNG, GIF images allowed.";
            $error = true;
        }
        else if($file['size'] > 5 * 1024 * 1024){ // 5MB limit
            $msg = "Image size must be less than 5MB.";
            $error = true;
        }
        else {
            // Validate and upload certificate for expert
            $certificate_filename = null;
            if($role === 'expert' && !empty($_FILES['certificate']['name'])){
                $cert_file = $_FILES['certificate'];
                $cert_allowed = ['pdf', 'jpg', 'jpeg', 'png'];
                $cert_ext = strtolower(pathinfo($cert_file['name'], PATHINFO_EXTENSION));
                
                if(!in_array($cert_ext, $cert_allowed)){
                    $msg = "Certificate must be PDF, JPG, JPEG, or PNG.";
                    $error = true;
                }
                else if($cert_file['size'] > 5 * 1024 * 1024){
                    $msg = "Certificate size must be less than 5MB.";
                    $error = true;
                }
                else {
                    $certificate_filename = 'cert_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $cert_ext;
                    $cert_filepath = __DIR__ . '/uploads/' . $certificate_filename;
                    
                    if(!move_uploaded_file($cert_file['tmp_name'], $cert_filepath)){
                        $msg = "Failed to upload certificate. Please try again.";
                        $error = true;
                    }
                }
            }
            
            if(!$error){
                // Create uploads directory if it doesn't exist
                if(!is_dir(__DIR__ . '/uploads')){
                    mkdir(__DIR__ . '/uploads', 0755, true);
                }
                
                $filename = 'profile_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $filepath = __DIR__ . '/uploads/' . $filename;
                
                if(move_uploaded_file($file['tmp_name'], $filepath)){
                    $stmt = $conn->prepare("INSERT INTO users (name,email,password,role,phone,address,nid_number,profile_photo,degree,certificate_file,status) VALUES (?,?,?,?,?,?,?,?,?,?,'pending')");
                    $stmt->bind_param("ssssssssss", $name, $email, $password, $role, $phone, $address, $nid_number, $filename, $degree, $certificate_filename);
                    
                    if($stmt->execute()){
                        $msg = "Registration successful! Please wait for admin approval.";
                    } else{
                        $msg = "Registration failed or email already exists.";
                        $error = true;
                        unlink($filepath); // Delete uploaded image if DB insert fails
                        if($certificate_filename && file_exists(__DIR__ . '/uploads/' . $certificate_filename)){
                            unlink(__DIR__ . '/uploads/' . $certificate_filename);
                        }
                    }
                    $stmt->close();
                } else {
                    $msg = "Failed to upload image. Please try again.";
                    $error = true;
                    if($certificate_filename && file_exists(__DIR__ . '/uploads/' . $certificate_filename)){
                        unlink(__DIR__ . '/uploads/' . $certificate_filename);
                    }
                }
            }
        }
    }
}

render_header('Register', [], false);
?>

<div class="card" style="max-width:520px;margin:0 auto;">
    <h3>Create Account</h3>
    <?php if($msg): ?><div class="message <?php echo $error ? 'error' : ''; ?>"><?php echo e($msg); ?></div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <label>Full Name</label>
        <input type="text" name="name" placeholder="Full Name" required>

        <label>Email</label>
        <input type="email" name="email" placeholder="Email" required>

        <label>Phone</label>
        <input type="text" name="phone" placeholder="Phone (optional)">

        <label>Address</label>
        <input type="text" name="address" placeholder="Address (optional)">

        <label>NID Number <span style="color:red;">*</span></label>
        <input type="text" name="nid_number" placeholder="National ID Number (5-50 alphanumeric)" required>

        <label>Profile Image <span style="color:red;">*</span></label>
        <input type="file" name="profile_image" accept="image/jpeg,image/jpg,image/png,image/gif" required>
        <small style="color:#5f6b63;display:block;margin-bottom:12px;">Accepted formats: JPG, JPEG, PNG, GIF (Max
            5MB)</small>

        <label>Password</label>
        <input type="password" name="password" placeholder="Password" required>

        <label>Role</label>
        <select name="role" id="roleSelect" required onchange="toggleExpertFields()">
            <option value="farmer">Farmer</option>
            <option value="buyer">Buyer</option>
            <option value="expert">Expert</option>
        </select>

        <div id="expertFields" style="display:none;">
            <label>Degree <span style="color:red;">*</span></label>
            <select name="degree" id="degreeSelect">
                <option value="">-- Select Degree --</option>
                <option value="Bachelor of Science in Agriculture">Bachelor of Science in Agriculture</option>
                <option value="Master of Science in Agriculture">Master of Science in Agriculture</option>
                <option value="PhD in Agricultural Sciences">PhD in Agricultural Sciences</option>
                <option value="Doctor of Veterinary Medicine (DVM)">Doctor of Veterinary Medicine (DVM)</option>
                <option value="Bachelor of Agricultural Engineering">Bachelor of Agricultural Engineering</option>
                <option value="Master of Agricultural Engineering">Master of Agricultural Engineering</option>
                <option value="PhD in Agronomy">PhD in Agronomy</option>
                <option value="PhD in Horticulture">PhD in Horticulture</option>
                <option value="PhD in Soil Science">PhD in Soil Science</option>
                <option value="PhD in Plant Pathology">PhD in Plant Pathology</option>
                <option value="PhD in Entomology">PhD in Entomology</option>
            </select>

            <label>Certificate/Degree Document <span style="color:red;">*</span></label>
            <input type="file" name="certificate" id="certificateInput" accept=".pdf,.jpg,.jpeg,.png">
            <small style="color:#5f6b63;display:block;margin-bottom:12px;">Upload your degree certificate (PDF, JPG, PNG - Max 5MB)</small>
        </div>

        <button type="submit" name="register">Register</button>
    </form>
    <p>Already registered? <a href="login.php">Login</a></p>
</div>

<script>
function toggleExpertFields() {
    const role = document.getElementById('roleSelect').value;
    const expertFields = document.getElementById('expertFields');
    const degreeSelect = document.getElementById('degreeSelect');
    const certificateInput = document.getElementById('certificateInput');
    
    if(role === 'expert') {
        expertFields.style.display = 'block';
        degreeSelect.required = true;
        certificateInput.required = true;
    } else {
        expertFields.style.display = 'none';
        degreeSelect.required = false;
        certificateInput.required = false;
    }
}
</script>

<?php render_footer(); ?>