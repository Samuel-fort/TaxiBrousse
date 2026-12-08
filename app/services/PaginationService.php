<?php
class PaginationService
{
    public function create($total, $requestedPage, $perPage, $path, array $queryParams)
    {
        $total = max(0, (int)$total);
        $perPage = max(1, (int)$perPage);
        $totalPages = (int)ceil($total / $perPage);
        $page = max(1, (int)$requestedPage);

        if ($totalPages > 0) {
            $page = min($page, $totalPages);
        }

        $queryParams = $this->withoutPage($queryParams);

        return array(
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
            'offset' => ($page - 1) * $perPage,
            'previousUrl' => $page > 1 ? $this->urlForPage($path, $queryParams, $page - 1) : null,
            'nextUrl' => $page < $totalPages
                ? $this->urlForPage($path, $queryParams, $page + 1)
                : null
        );
    }

    private function withoutPage(array $queryParams)
    {
        unset($queryParams['page']);
        return $queryParams;
    }

    private function urlForPage($path, array $queryParams, $page)
    {
        $queryParams['page'] = $page;
        return $path . '?' . http_build_query($queryParams);
    }
}
