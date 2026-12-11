<?php
class DashboardRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findMetrics($startAt, $endAt)
    {
        $period = $this->periodReservationsSql();
        $statement = $this->pdo->prepare(
            'SELECT
                COALESCE(SUM(p.seats), 0) AS total_seats,
                COALESCE(SUM(COALESCE(reservations.reserved_seats, 0)), 0) AS reserved_seats
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN (' . $period . ') reservations ON reservations.product_id = p.id
             WHERE p.deleted_at IS NULL
                AND c.deleted_at IS NULL
                AND p.departure_at >= :start_at
                AND p.departure_at < :end_at'
        );
        $statement->execute(array(
            ':confirmed_status' => 'confirmed',
            ':start_at' => $startAt,
            ':end_at' => $endAt
        ));
        $capacity = $statement->fetch();

        $statement = $this->pdo->prepare(
            'SELECT
                COALESCE(SUM(
                    CASE WHEN o.paid = 1 THEN ol.quantity * ol.unit_price ELSE 0 END
                ), 0) AS collected_amount,
                COUNT(DISTINCT CASE WHEN o.paid = 0 THEN o.id END) AS unpaid_orders
             FROM order_lines ol
             INNER JOIN orders o ON o.id = ol.order_id
             INNER JOIN products p ON p.id = ol.product_id
             INNER JOIN categories c ON c.id = p.category_id
             WHERE o.status = :confirmed_status
                AND o.deleted_at IS NULL
                AND p.deleted_at IS NULL
                AND c.deleted_at IS NULL
                AND p.departure_at >= :start_at
                AND p.departure_at < :end_at'
        );
        $statement->execute(array(
            ':confirmed_status' => 'confirmed',
            ':start_at' => $startAt,
            ':end_at' => $endAt
        ));
        $payments = $statement->fetch();

        return array(
            'total_seats' => (int)$capacity['total_seats'],
            'reserved_seats' => (int)$capacity['reserved_seats'],
            'collected_amount' => (int)$payments['collected_amount'],
            'unpaid_orders' => (int)$payments['unpaid_orders']
        );
    }

    public function findReservationsByCategory($startAt, $endAt)
    {
        $statement = $this->pdo->prepare(
            'SELECT c.id, c.name, COALESCE(SUM(reservations.reserved_seats), 0) AS reserved_seats
             FROM categories c
             INNER JOIN products p ON p.category_id = c.id
                AND p.deleted_at IS NULL
                AND p.departure_at >= :start_at
                AND p.departure_at < :end_at
             LEFT JOIN (
                ' . $this->periodReservationsSql() . '
             ) reservations ON reservations.product_id = p.id
             WHERE c.deleted_at IS NULL
             GROUP BY c.id, c.name
             ORDER BY c.name COLLATE NOCASE ASC, c.id ASC'
        );
        $statement->execute(array(
            ':confirmed_status' => 'confirmed',
            ':start_at' => $startAt,
            ':end_at' => $endAt
        ));

        return $statement->fetchAll();
    }

    public function findNearlyFullDepartures($startAt, $endAt, $threshold)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                p.id,
                p.departure_at,
                p.seats,
                c.id AS category_id,
                c.name AS category_name,
                reservations.reserved_seats
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN (
                ' . $this->periodReservationsSql() . '
             ) reservations ON reservations.product_id = p.id
             WHERE p.deleted_at IS NULL
                AND c.deleted_at IS NULL
                AND p.departure_at >= :start_at
                AND p.departure_at < :end_at
                AND p.departure_at > CURRENT_TIMESTAMP
                AND reservations.reserved_seats * 100 >= p.seats * :threshold
             ORDER BY p.departure_at ASC, p.id ASC'
        );
        $statement->execute(array(
            ':confirmed_status' => 'confirmed',
            ':start_at' => $startAt,
            ':end_at' => $endAt,
            ':threshold' => (int)$threshold
        ));

        return $statement->fetchAll();
    }

    private function periodReservationsSql()
    {
        return 'SELECT ol.product_id, SUM(ol.quantity) AS reserved_seats
                FROM order_lines ol
                INNER JOIN orders o ON o.id = ol.order_id
                WHERE o.status = :confirmed_status
                    AND o.deleted_at IS NULL
                GROUP BY ol.product_id';
    }
}
