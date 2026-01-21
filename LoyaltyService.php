<?php
// services/LoyaltyService.php

class LoyaltyService {
    private $conn;
    
    // Tier thresholds
    const BRONZE_MIN = 0;
    const SILVER_MIN = 5000;
    const GOLD_MIN = 15000;
    const PLATINUM_MIN = 30000;
    
    // Points per peso spent
    const POINTS_PER_PESO = 0.1;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function handleVisitCompleted($phone, $amount, $type = 'appointment', $reference_id = null) {
        // Find or create customer
        $customer_id = $this->getOrCreateCustomer($phone);
        
        if (!$customer_id) return false;
        
        // Calculate points
        $points_earned = floor($amount * self::POINTS_PER_PESO);
        
        // Record transaction
        $stmt = $this->conn->prepare("
            INSERT INTO loyalty_transactions 
            (customer_id, transaction_type, points, description, reference_id, reference_type)
            VALUES (?, 'earn', ?, ?, ?, ?)
        ");
        $desc = "Purchase - ₱" . number_format($amount, 2);
        $stmt->bind_param("iisis", $customer_id, $points_earned, $desc, $reference_id, $type);
        $stmt->execute();
        
        // Update customer totals
        $stmt = $this->conn->prepare("
            UPDATE customers 
            SET loyalty_points = loyalty_points + ?,
                total_visits = total_visits + 1,
                total_spent = total_spent + ?,
                last_visit_date = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("idi", $points_earned, $amount, $customer_id);
        $stmt->execute();
        
        // Update tier
        $this->updateTier($customer_id);
        
        return true;
    }
    
    private function getOrCreateCustomer($phone) {
        // Check if exists
        $stmt = $this->conn->prepare("SELECT id FROM customers WHERE phone = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            return $row['id'];
        }
        
        // Create new
        $stmt = $this->conn->prepare("
            INSERT INTO customers (phone, loyalty_points, loyalty_tier, total_visits, total_spent)
            VALUES (?, 0, 'Bronze', 0, 0)
        ");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        
        return $this->conn->insert_id;
    }
    
    private function updateTier($customer_id) {
        $stmt = $this->conn->prepare("SELECT total_spent FROM customers WHERE id = ?");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        $spent = $row['total_spent'];
        
        if ($spent >= self::PLATINUM_MIN) {
            $tier = 'Platinum';
        } elseif ($spent >= self::GOLD_MIN) {
            $tier = 'Gold';
        } elseif ($spent >= self::SILVER_MIN) {
            $tier = 'Silver';
        } else {
            $tier = 'Bronze';
        }
        
        $stmt = $this->conn->prepare("UPDATE customers SET loyalty_tier = ? WHERE id = ?");
        $stmt->bind_param("si", $tier, $customer_id);
        $stmt->execute();
    }
}