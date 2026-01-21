<?php
// Fetch active therapist (limit 4 for homepage preview)
$therapists_query = $conn->query("SELECT * FROM therapists WHERE is_active = 1 ORDER BY name ASC LIMIT 4");
?>

<!-- THERAPISTS SECTION - Homepage Component -->
<section style="background: #f8f5ef; padding: 80px 20px;">
  <div style="max-width: 1400px; margin: 0 auto;">
    
    <!-- Header -->
    <div style="text-align: center; margin-bottom: 60px;">
      <p style="color: #d4b26a; text-transform: uppercase; letter-spacing: 2px; font-size: 14px; margin-bottom: 10px;">
        Meet Our Team
      </p>
      <h2 style="font-family: 'Playfair Display', serif; font-size: 3rem; color: #0e3f37; margin-bottom: 15px;">
        Expert Therapists
      </h2>
      <p style="color: #666; max-width: 600px; margin: 0 auto;">
        Our certified professionals dedicated to your wellness and relaxation.
      </p>
    </div>

    <!-- Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; max-width: 1200px; margin: 0 auto;">
      
      <?php if ($therapists_query && $therapists_query->num_rows > 0): ?>
        <?php while($therapist = $therapists_query->fetch_assoc()): ?>
          
          <!-- Therapist Card -->
          <div style="background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); transition: transform 0.2s;">
            
            <!-- Image -->
            <div style="width: 100%; height: 280px; background: linear-gradient(135deg, #f8f5ef, #e2d4c3); display: flex; align-items: center; justify-content: center; overflow: hidden;">
              <?php if(!empty($therapist['image']) && file_exists($therapist['image'])): ?>
                <img src="<?= $therapist['image'] ?>" alt="<?= htmlspecialchars($therapist['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
              <?php else: ?>
                <!-- Avatar -->
                <div style="width: 100px; height: 100px; border-radius: 50%; background: #d4b26a; display: flex; align-items: center; justify-content: center;">
                  <span style="font-size: 3rem; color: white; font-weight: bold;">
                    <?= strtoupper(substr($therapist['name'], 0, 1)) ?>
                  </span>
                </div>
              <?php endif; ?>
            </div>
            
            <!-- Content -->
            <div style="padding: 20px;">
              <h3 style="font-family: 'Playfair Display', serif; font-size: 1.5rem; color: #0e3f37; margin: 0 0 10px 0;">
                <?= htmlspecialchars($therapist['name']) ?>
              </h3>
              
              <?php if(!empty($therapist['specialization'])): ?>
                <p style="color: #d4b26a; font-size: 14px; margin: 0 0 10px 0;">
                  <?= htmlspecialchars($therapist['specialization']) ?>
                </p>
              <?php endif; ?>
              
              <?php if(!empty($therapist['phone'])): ?>
                <p style="color: #666; font-size: 13px; margin: 0 0 15px 0;">
                  📞 <?= htmlspecialchars($therapist['phone']) ?>
                </p>
              <?php endif; ?>
              
              <!-- Book Button -->
              <a href="index.php?therapist_id=<?= $therapist['id'] ?>#appointment-section" 
                 style="display: inline-block; margin-top: 10px; padding: 10px 20px; background: #d4b26a; color: white; text-decoration: none; border-radius: 6px; font-size: 14px; transition: background 0.3s;">
                Book with <?= htmlspecialchars(explode(' ', $therapist['name'])[0]) ?> →
              </a>
            </div>
            
          </div>
          
        <?php endwhile; ?>
      <?php else: ?>
        <p style="text-align: center; grid-column: 1/-1; color: #999;">No therapist available</p>
      <?php endif; ?>
      
    </div>
    
    <!-- View All Button -->
    <?php if ($therapists_query && $therapists_query->num_rows > 0): ?>
    <div style="text-align: center; margin-top: 50px;">
      <a href="therapist.php" style="display: inline-block; padding: 15px 40px; background: #d4b26a; color: white; text-decoration: none; border-radius: 8px; font-weight: 500; transition: background 0.3s;">
        View All Therapists →
      </a>
    </div>
    <?php endif; ?>
    
  </div>
</section>

<script>
// Pre-select therapist if coming from URL
document.addEventListener('DOMContentLoaded', function() {
  const urlParams = new URLSearchParams(window.location.search);
  const therapistId = urlParams.get('therapist_id');
  
  if (therapistId) {
    setTimeout(function() {
      const therapistSelect = document.getElementById('therapist-select');
      if (therapistSelect) {
        therapistSelect.value = therapistId;
      }
    }, 200);
  }
});
</script>