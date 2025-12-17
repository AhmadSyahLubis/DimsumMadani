function validatePrice(price) {
    const maxPrice = 100000;
    if (price > maxPrice) {
        alert('Product price cannot exceed Rp 100.000');
        return false;
    }
    return true;
}