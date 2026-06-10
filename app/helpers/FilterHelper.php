<?php

class FilterHelper
{
    private array $allowedColumns;
    private array $allowedOperators;
    private array $filters;
    private string $where = ' WHERE 1 ';
    private array $params = [];

    public function __construct(array $filters, array $allowedColumns, array $allowedOperators)
    {
        $this->filters = $filters;
        $this->allowedColumns = $allowedColumns;
        $this->allowedOperators = $allowedOperators;
    }

    public function build(): void
    {
        foreach ($this->filters as $i => $filter) {
            if ($i == 0) $this->where .= " AND ";
            $col = $filter['column'] ?? '';
            $op = $filter['operator'] ?? '=';
            $op1 = $op == "%-" || $op == "-%" ? "LIKE" : $op;
            $val = $filter['value'] ?? '';
            $logic = ($i > 0) ? ($filter['logic'] ?? 'AND') : '';
            $type = $filter['type'] ?? 'text';

            // if (!in_array($col, $this->allowedColumns)) continue;
            // if (!in_array($op1, $this->allowedOperators)) continue;

            $param = ":filter_$i";
            $clause = '';

            if (strpos($type, 'date') !== false) {
                $dateFilter = $filter['date_filter'] ?? '';
                $clause = $this->buildDateClause($col, $dateFilter, $filter, $param, $op);
                // if (!$clause) continue;
            } else {
                $clause = "$col $op1 $param";
                $this->params[$param] =  strtoupper($op) === 'LIKE' || strtoupper($op) === 'NOT LIKE' ? "%$val%" : (strtoupper($op) === '%-' ? "%$val" : (strtoupper($op) === '-%' ? "$val%" :  $val));
            }

            if ($logic) $this->where .= " $logic ";
            $this->where .= "($clause)";
        }
    }

    private function buildDateClause(string $col, string $dateFilter, array $filter, string $param, string $op): ?string
    {
        switch ($dateFilter) {
            case 'today':
                return "DATE($col) $op CURDATE()";
            case 'this_week':
                return "YEARWEEK($col, 1) $op YEARWEEK(CURDATE(), 1)";
            case 'this_month':
                return "MONTH($col) $op MONTH(CURDATE()) AND YEAR($col) = YEAR(CURDATE())";
            case 'this_quarter':
                return "QUARTER($col) $op QUARTER(CURDATE()) AND YEAR($col) = YEAR(CURDATE())";
            case 'this_semester':
                $month = date('n');
                $range = ($month <= 6) ? [1, 6] : [7, 12];
                return "MONTH($col) BETWEEN {$range[0]} AND {$range[1]} AND YEAR($col) = YEAR(CURDATE())";
            case 'this_year':
                return "YEAR($col) $op YEAR(CURDATE())";
            case 'on_date':
                if (!empty($filter['date_value'])) {
                    $this->params[$param] = $filter['date_value'];
                    return "DATE($col) $op $param";
                }
                return null;
            case 'custom_range':
                $from = $filter['date_from'] ?? '';
                $to = $filter['date_to'] ?? '';
                if ($from && $to) {
                    $param1 = $param . "_from";
                    $param2 = $param . "_to";
                    $this->params[$param1] = $from;
                    $this->params[$param2] = $to;
                    return "DATE($col) BETWEEN $param1 AND $param2";
                } elseif ($from) {
                    $this->params[$param] = $from;
                    return "DATE($col) >= $param";
                } elseif ($to) {
                    $this->params[$param] = $to;
                    return "DATE($col) <= $param";
                }
                return null;
            default:
                return null;
        }
    }

    public function getWhere(): string
    {
        return $this->where;
    }

    public function getParams(): array
    {
        return $this->params;
    }
}
