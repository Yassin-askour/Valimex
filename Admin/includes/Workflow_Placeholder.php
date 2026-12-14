<section class="card admin-workflow-placeholder" aria-labelledby="admin-workflow-title">
    <div class="card-body">
        <div class="admin-section-title">
            <i class="ti ti-clipboard-list" aria-hidden="true"></i>
            <div>
                <h1 id="admin-workflow-title"><?= parcelText($adminWorkflowTitle) ?></h1>
                <p class="text-muted">Consultez les bons existants depuis la liste.</p>
                <?php if (valimexCanRoute('admin', $adminWorkflowList)): ?>
                    <a class="btn btn-outline-primary" href="<?= Admin_URL_ . $adminWorkflowList ?>">
                        <?= parcelText($adminWorkflowLabel) ?> <i class="ti ti-arrow-right" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
