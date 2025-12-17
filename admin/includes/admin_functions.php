<?php
require_once __DIR__ . '/../../config/database.php';

class AdminFunctions {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getSalesData() {
        $query = "SELECT p.name, COUNT(od.id) as total_sales 
                  FROM products p 
                  LEFT JOIN order_details od ON p.id = od.product_id 
                  LEFT JOIN orders o ON od.order_id = o.id 
                  WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                  GROUP BY p.id 
                  ORDER BY total_sales DESC 
                  LIMIT 10";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderStatistics() {
        $query = "SELECT 
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
            COUNT(CASE WHEN status = 'processing' THEN 1 END) as processing_orders,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_orders,
            COUNT(*) as total_orders
            FROM orders";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRevenueData() {
        $query = "SELECT DATE(created_at) as date, SUM(total_amount) as revenue 
                  FROM orders 
                  WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                  GROUP BY DATE(created_at)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}