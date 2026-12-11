<?php
class DashboardController
{
    public static function index()
    {
        Auth::requireRole('manager');

        $query = Flight::request()->query->getData();
        $startDate = self::queryValue($query, 'from', date('Y-m-01'));
        $endDate = self::queryValue($query, 'to', date('Y-m-t'));
        $error = '';

        if (!self::validDate($startDate) || !self::validDate($endDate)) {
            $error = 'Saisissez des dates de période valides.';
        } elseif ($startDate > $endDate) {
            $error = 'La date de début doit précéder ou correspondre à la date de fin.';
        }

        $metrics = null;
        $categories = array();
        $departures = array();
        $periodLabel = self::periodLabel($startDate, $endDate);

        if ($error === '') {
            $startAt = $startDate . ' 00:00:00';
            $endDateTime = DateTime::createFromFormat('!Y-m-d', $endDate);
            $endDateTime->modify('+1 day');
            $endAt = $endDateTime->format('Y-m-d') . ' 00:00:00';
            $repository = new DashboardRepository(Flight::db());
            $metrics = $repository->findMetrics($startAt, $endAt);
            $metrics['fill_rate'] = $metrics['total_seats'] > 0
                ? round($metrics['reserved_seats'] / $metrics['total_seats'] * 100, 1)
                : 0;
            $categories = $repository->findReservationsByCategory($startAt, $endAt);
            $departures = $repository->findNearlyFullDepartures($startAt, $endAt, 90);
        }

        render('dashboard/index', array(
            'title' => 'Tableau de bord',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'periodLabel' => $periodLabel,
            'error' => $error,
            'metrics' => $metrics,
            'categories' => $categories,
            'departures' => $departures
        ));
    }

    private static function queryValue(array $query, $key, $default)
    {
        if (!array_key_exists($key, $query)) {
            return (string)$default;
        }

        return is_scalar($query[$key]) ? (string)$query[$key] : '';
    }

    private static function validDate($value)
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return false;
        }

        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private static function periodLabel($startDate, $endDate)
    {
        if (!self::validDate($startDate) || !self::validDate($endDate)) {
            return 'Dates saisies';
        }

        $start = DateTime::createFromFormat('!Y-m-d', $startDate);
        $end = DateTime::createFromFormat('!Y-m-d', $endDate);

        return $start->format('d/m/Y') . ' au ' . $end->format('d/m/Y');
    }
}
