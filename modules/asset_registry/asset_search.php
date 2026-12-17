<form method="GET" action="index.php" class="pcms-filter-card" id="assetFilterForm">
    <?php if (!empty($isArchiveView)): ?>
    <input type="hidden" name="view" value="archived">
    <?php endif; ?>
    <div class="pcms-filter-field pcms-filter-field--search">
        <label for="searchInput">Search Keyword</label>
        <input
            type="search"
            id="searchInput"
            name="search"
            value="<?= htmlspecialchars($assetFilters['search']) ?>"
            placeholder="Asset ID, Name, Custodian, Location..."
            aria-label="Search Assets"
        >
    </div>

    <div class="pcms-filter-field">
        <label for="categoryFilter">Category</label>
        <select id="categoryFilter" name="category" aria-label="Filter by category">
            <option value="">All Categories</option>
            <?php foreach (($assetFilterOptions['categories'] ?? []) as $category): ?>
            <option value="<?= htmlspecialchars($category) ?>" <?= $assetFilters['category'] === $category ? 'selected' : '' ?>>
                <?= htmlspecialchars($category) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="pcms-filter-field">
        <label for="statusFilter">Custody Status</label>
        <select id="statusFilter" name="status" aria-label="Filter by status">
            <option value="">All Status</option>
            <?php foreach (($assetFilterOptions['statuses'] ?? []) as $status): ?>
            <option value="<?= htmlspecialchars($status) ?>" <?= $assetFilters['status'] === $status ? 'selected' : '' ?>>
                <?= htmlspecialchars($status) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="pcms-filter-field">
        <label for="locationFilter">Location</label>
        <select id="locationFilter" name="location" aria-label="Filter by location">
            <option value="">All Locations</option>
            <?php foreach (($assetFilterOptions['locations'] ?? []) as $location): ?>
            <option value="<?= htmlspecialchars($location) ?>" <?= $assetFilters['location'] === $location ? 'selected' : '' ?>>
                <?= htmlspecialchars($location) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="pcms-filter-field">
        <label for="lifecycleFilter">Lifecycle Stage</label>
        <select id="lifecycleFilter" name="lifecycle" aria-label="Filter by lifecycle">
            <option value="">All Lifecycle Stages</option>
            <?php foreach (($assetFilterOptions['lifecycles'] ?? []) as $lifecycle): ?>
            <option value="<?= htmlspecialchars($lifecycle) ?>" <?= $assetFilters['lifecycle'] === $lifecycle ? 'selected' : '' ?>>
                <?= htmlspecialchars($lifecycle) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="pcms-filter-field">
        <label for="sortFilter">Sort Order</label>
        <select id="sortFilter" name="sort" aria-label="Sort Assets">
            <option value="">Registered order</option>
            <option value="oldest" <?= $assetFilters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest Asset First</option>
            <option value="newest" <?= $assetFilters['sort'] === 'newest' ? 'selected' : '' ?>>Newest Asset First</option>
            <option value="highest_usage" <?= $assetFilters['sort'] === 'highest_usage' ? 'selected' : '' ?>>Highest Lifecycle Usage</option>
            <option value="closest_limit" <?= $assetFilters['sort'] === 'closest_limit' ? 'selected' : '' ?>>Closest to Useful-Life Limit</option>
        </select>
    </div>

    <div class="pcms-filter-actions">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <span>Search</span>
        </button>
        <a href="<?= !empty($isArchiveView) ? 'index.php?view=archived' : 'index.php' ?>" class="pcms-filter-reset">Reset</a>
    </div>
</form>
