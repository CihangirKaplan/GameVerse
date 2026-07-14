<div class="col">
    <div class="card h-100 game-card shadow border-0 overflow-hidden">
        <a href="oyun_detay.php?id=<?php echo $row['id']; ?>" class="text-decoration-none text-reset">
            <div class="position-relative overflow-hidden">
                <img src="<?php echo !empty($row['kapak_resmi']) ? htmlspecialchars($row['kapak_resmi']) : 'assets/img/no-image.jpg'; ?>" 
                     class="card-img-top zoom-effect" 
                     alt="<?php echo htmlspecialchars($row['ad']); ?>">
                
                <?php if($row['ort_puan'] > 0): ?>
                <div class="rating-badge position-absolute top-0 end-0 m-3">
                    <i class="fas fa-star text-warning"></i> <?php echo number_format($row['ort_puan'], 1); ?>
                </div>
                <?php endif; ?>
                
                <div class="position-absolute bottom-0 start-0 m-3">
                    <span class="badge bg-dark bg-opacity-75 backdrop-blur">
                        <?php echo htmlspecialchars($row['tur']); ?>
                    </span>
                </div>
            </div>
            
            <div class="card-body">
                <h5 class="card-title fw-bold text-truncate mb-1"><?php echo htmlspecialchars($row['ad']); ?></h5>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="text-primary fw-bold">
                        <?php echo $row['fiyat'] > 0 ? number_format($row['fiyat'], 2) . ' ₺' : 'Ücretsiz'; ?>
                    </span>
                    <small class="text-muted">
                        <i class="fas fa-comment me-1"></i> <?php echo $row['yorum_sayisi']; ?>
                    </small>
                </div>
            </div>
        </a>
    </div>
</div>