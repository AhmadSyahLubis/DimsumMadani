function validateProductPrice($price) {
    $maxPrice = 100000; // Maximum price in Rupiah
    if ($price > $maxPrice) {
        return "Product price cannot exceed Rp 100.000";
    }
    return null;
}