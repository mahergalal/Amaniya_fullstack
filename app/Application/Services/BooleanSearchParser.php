<?php

namespace App\Application\Services;

use Illuminate\Support\Facades\DB;

/**
 * Boolean Search Parser Service
 * 
 * Parses boolean search expressions with AND, OR, NOT operators and parentheses.
 * Supports both keyword operators (AND, OR, NOT) and symbol operators (&, ||, !).
 * 
 * Supports queries like:
 * - "developer AND python" or "developer & python"
 * - "developer OR designer" or "developer || designer"
 * - "developer NOT junior" or "developer ! junior" or "! junior"
 * - "(developer AND python) OR (designer AND figma)"
 * - "(java || python) & (senior || expert) ! junior"
 */
class BooleanSearchParser
{
    /**
     * Apply boolean search to the query.
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query The query builder
     * @param string $searchTerm The search term with boolean operators
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function applyBooleanSearch($query, string $searchTerm): \Illuminate\Database\Eloquent\Builder
    {
        $searchTerm = trim($searchTerm);
        
        if (empty($searchTerm)) {
            return $query;
        }
        
        // If no boolean operators, use simple search
        if (!$this->hasBooleanOperators($searchTerm)) {
            return $this->applySimpleSearch($query, $searchTerm);
        }
        
        // Normalize the expression
        $expression = $this->normalizeExpression($searchTerm);
        
        // Parse and apply the boolean expression
        $query->where(function ($q) use ($expression) {
            $this->parseAndApply($q, $expression);
        });
        
        return $query;
    }
    
    /**
     * Check if the search term contains boolean operators.
     */
    private function hasBooleanOperators(string $searchTerm): bool
    {
        // Check for boolean operators (keywords and symbols)
        return preg_match('/\b(AND|OR|NOT)\b/i', $searchTerm) || 
               strpos($searchTerm, '&') !== false || 
               strpos($searchTerm, '||') !== false || 
               strpos($searchTerm, '!') !== false ||
               strpos($searchTerm, '(') !== false || 
               strpos($searchTerm, ')') !== false;
    }
    
    /**
     * Normalize the expression for parsing.
     */
    private function normalizeExpression(string $expression): string
    {
        // Replace multiple spaces with single space
        $expression = preg_replace('/\s+/', ' ', $expression);
        
        // Replace symbol operators with keyword operators for consistent parsing
        // Handle || first (two characters) - must be before handling single characters
        // Match || with or without spaces around it
        $expression = preg_replace('/(\S)\|\|(\S)/', '$1 OR $2', $expression); // developer||designer
        $expression = preg_replace('/(\S)\|\|\s+/', '$1 OR ', $expression); // developer|| designer
        $expression = preg_replace('/\s+\|\|(\S)/', ' OR $1', $expression); // developer ||designer
        $expression = preg_replace('/\s*\|\|\s*/', ' OR ', $expression); // developer || designer
        
        // Handle & operator (with or without spaces)
        $expression = preg_replace('/(\S)&(\S)/', '$1 AND $2', $expression); // developer&python
        $expression = preg_replace('/(\S)&\s+/', '$1 AND ', $expression); // developer& python
        $expression = preg_replace('/\s+&(\S)/', ' AND $1', $expression); // developer &python
        $expression = preg_replace('/\s*&\s*/', ' AND ', $expression); // developer & python
        
        // Handle ! operator (prefix operator, can appear before terms or with spaces)
        // !term -> NOT term (add space before NOT to separate from previous word)
        // Check for ! at start of string or after space first
        $expression = preg_replace('/\s!(\S)/', ' NOT $1', $expression); // developer !junior
        // Then handle ! at start of string
        $expression = preg_replace('/^!(\S)/', 'NOT $1', $expression); // !junior
        // Then handle ! with word before it (no space)
        $expression = preg_replace('/(\S)!(\S)/', '$1 NOT $2', $expression); // developer!junior
        // Handle ! with spaces around it
        $expression = preg_replace('/\s+!\s+/', ' NOT ', $expression); // developer ! junior
        
        // Add spaces around parentheses if missing
        $expression = preg_replace('/\s*\(\s*/', ' ( ', $expression);
        $expression = preg_replace('/\s*\)\s*/', ' ) ', $expression);
        
        // Ensure spaces around keyword operators (normalize existing keywords)
        $expression = preg_replace('/\s+(AND|OR|NOT)\s+/i', ' $1 ', $expression);
        $expression = preg_replace('/(\S)(AND|OR|NOT)(\S)/i', '$1 $2 $3', $expression);
        $expression = preg_replace('/(\S)(AND|OR|NOT)\s+/i', '$1 $2 ', $expression);
        $expression = preg_replace('/\s+(AND|OR|NOT)(\S)/i', ' $1 $2', $expression);
        
        // Clean up multiple spaces
        $expression = preg_replace('/\s+/', ' ', $expression);
        
        return trim($expression);
    }
    
    /**
     * Parse and apply the boolean expression to the query.
     */
    private function parseAndApply($query, string $expression): void
    {
        // Tokenize the expression
        $tokens = $this->tokenize($expression);
        
        // Build query from tokens
        $this->buildQuery($query, $tokens);
    }
    
    /**
     * Tokenize the expression.
     */
    private function tokenize(string $expression): array
    {
        $tokens = [];
        $parts = explode(' ', $expression);
        
        foreach ($parts as $part) {
            $part = trim($part);
            if (empty($part)) {
                continue;
            }
            
            // Check if it's an operator
            if (preg_match('/^(AND|OR|NOT)$/i', $part)) {
                $tokens[] = ['type' => 'operator', 'value' => strtoupper($part)];
            } elseif ($part === '(') {
                $tokens[] = ['type' => 'paren', 'value' => '('];
            } elseif ($part === ')') {
                $tokens[] = ['type' => 'paren', 'value' => ')'];
            } else {
                // Remove quotes if present
                $term = trim($part, '"\'');
                if (!empty($term)) {
                    $tokens[] = ['type' => 'term', 'value' => $term];
                }
            }
        }
        
        return $tokens;
    }
    
    /**
     * Build query from tokens using recursive descent parsing.
     */
    private function buildQuery($query, array &$tokens, int $precedence = 0): void
    {
        if (empty($tokens)) {
            return;
        }
        
        // Parse OR expressions (lowest precedence)
        $this->parseOrExpression($query, $tokens);
    }
    
    /**
     * Parse OR expression.
     */
    private function parseOrExpression($query, array &$tokens): void
    {
        $this->parseAndExpression($query, $tokens);
        
        while (!empty($tokens) && isset($tokens[0]) && 
               $tokens[0]['type'] === 'operator' && 
               strtoupper($tokens[0]['value']) === 'OR') {
            array_shift($tokens); // Remove OR
            
            $query->orWhere(function ($q) use (&$tokens) {
                $this->parseAndExpression($q, $tokens);
            });
        }
    }
    
    /**
     * Parse AND expression.
     */
    private function parseAndExpression($query, array &$tokens): void
    {
        $this->parseNotExpression($query, $tokens);
        
        while (!empty($tokens) && isset($tokens[0]) && 
               $tokens[0]['type'] === 'operator' && 
               strtoupper($tokens[0]['value']) === 'AND') {
            array_shift($tokens); // Remove AND
            
            $query->where(function ($q) use (&$tokens) {
                $this->parseNotExpression($q, $tokens);
            });
        }
    }
    
    /**
     * Parse NOT expression.
     */
    private function parseNotExpression($query, array &$tokens): void
    {
        $isNot = false;
        
        // Handle NOT operator
        if (!empty($tokens) && isset($tokens[0]) && 
            $tokens[0]['type'] === 'operator' && 
            strtoupper($tokens[0]['value']) === 'NOT') {
            array_shift($tokens); // Remove NOT
            $isNot = true;
        }
        
        // Parse the factor (term or parenthesized expression)
        $this->parseFactor($query, $tokens, $isNot);
    }
    
    /**
     * Parse factor (term or parenthesized expression).
     */
    private function parseFactor($query, array &$tokens, bool $isNot = false): void
    {
        if (empty($tokens)) {
            return;
        }
        
        $token = $tokens[0];
        
        if ($token['type'] === 'paren' && $token['value'] === '(') {
            array_shift($tokens); // Remove '('
            
            // Parse expression inside parentheses
            if ($isNot) {
                // For NOT with parentheses, exclude matching records using subquery
                $excludeIds = DB::table('worker_profiles')
                    ->select('worker_profiles.id')
                    ->where(function ($subQuery) use (&$tokens) {
                        $this->parseOrExpressionInSubquery($subQuery, $tokens);
                    })
                    ->pluck('id')
                    ->toArray();
                
                if (!empty($excludeIds)) {
                    $query->whereNotIn('worker_profiles.id', $excludeIds);
                }
            } else {
                $this->parseOrExpression($query, $tokens);
            }
            
            // Expect closing parenthesis
            if (empty($tokens) || $tokens[0]['type'] !== 'paren' || $tokens[0]['value'] !== ')') {
                throw new \InvalidArgumentException('Missing closing parenthesis');
            }
            array_shift($tokens); // Remove ')'
        } elseif ($token['type'] === 'term') {
            array_shift($tokens); // Remove term
            
            // Apply term search
            if ($isNot) {
                // For NOT, exclude records that match the term using subquery
                $term = $token['value'];
                $excludeIds = DB::table('worker_profiles')
                    ->select('worker_profiles.id')
                    ->where(function ($subQuery) use ($term) {
                        $this->applyTermSearchToSubquery($subQuery, $term);
                    })
                    ->pluck('id')
                    ->toArray();
                
                if (!empty($excludeIds)) {
                    $query->whereNotIn('worker_profiles.id', $excludeIds);
                }
            } else {
                $this->applyTermSearch($query, $token['value']);
            }
        } else {
            throw new \InvalidArgumentException('Unexpected token: ' . json_encode($token));
        }
    }
    
    /**
     * Parse OR expression in subquery (for NOT operations).
     */
    private function parseOrExpressionInSubquery($query, array &$tokens): void
    {
        $this->parseAndExpressionInSubquery($query, $tokens);
        
        while (!empty($tokens) && isset($tokens[0]) && 
               $tokens[0]['type'] === 'operator' && 
               strtoupper($tokens[0]['value']) === 'OR') {
            array_shift($tokens); // Remove OR
            
            $query->orWhere(function ($q) use (&$tokens) {
                $this->parseAndExpressionInSubquery($q, $tokens);
            });
        }
    }
    
    /**
     * Parse AND expression in subquery (for NOT operations).
     */
    private function parseAndExpressionInSubquery($query, array &$tokens): void
    {
        $this->parseNotExpressionInSubquery($query, $tokens);
        
        while (!empty($tokens) && isset($tokens[0]) && 
               $tokens[0]['type'] === 'operator' && 
               strtoupper($tokens[0]['value']) === 'AND') {
            array_shift($tokens); // Remove AND
            
            $query->where(function ($q) use (&$tokens) {
                $this->parseNotExpressionInSubquery($q, $tokens);
            });
        }
    }
    
    /**
     * Parse NOT expression in subquery (for NOT operations).
     */
    private function parseNotExpressionInSubquery($query, array &$tokens): void
    {
        $isNot = false;
        
        // Handle NOT operator
        if (!empty($tokens) && isset($tokens[0]) && 
            $tokens[0]['type'] === 'operator' && 
            strtoupper($tokens[0]['value']) === 'NOT') {
            array_shift($tokens); // Remove NOT
            $isNot = true;
        }
        
        // Parse the factor (term or parenthesized expression)
        if (!empty($tokens)) {
            $token = $tokens[0];
            
            if ($token['type'] === 'paren' && $token['value'] === '(') {
                array_shift($tokens); // Remove '('
                $this->parseOrExpressionInSubquery($query, $tokens);
                if (!empty($tokens) && $tokens[0]['type'] === 'paren' && $tokens[0]['value'] === ')') {
                    array_shift($tokens); // Remove ')'
                }
            } elseif ($token['type'] === 'term') {
                array_shift($tokens); // Remove term
                $this->applyTermSearchToSubquery($query, $token['value']);
            }
        }
    }
    
    /**
     * Apply term search to subquery.
     */
    private function applyTermSearchToSubquery($query, string $term): void
    {
        $term = trim($term);
        
        if (empty($term)) {
            return;
        }
        
        $query->where(function ($q) use ($term) {
            $q->whereRaw("first_name ILIKE ?", ["%{$term}%"])
              ->orWhereRaw("last_name ILIKE ?", ["%{$term}%"])
              ->orWhereRaw("(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '')) ILIKE ?", ["%{$term}%"])
              ->orWhere('nationality', 'ILIKE', "%{$term}%")
              ->orWhere('education', 'ILIKE', "%{$term}%")
              ->orWhere('country_of_residence', 'ILIKE', "%{$term}%")
              ->orWhere('profession', 'ILIKE', "%{$term}%")
              ->orWhere('worker_type', 'ILIKE', "%{$term}%")
              ->orWhere('specialization', 'ILIKE', "%{$term}%")
              ->orWhere('course', 'ILIKE', "%{$term}%")
              ->orWhere('highest_education', 'ILIKE', "%{$term}%")
              ->orWhere('institute_location', 'ILIKE', "%{$term}%")
              ->orWhere('bio', 'ILIKE', "%{$term}%");
        });
    }
    
    /**
     * Apply term search across all searchable fields.
     */
    private function applyTermSearch($query, string $term): void
    {
        $term = trim($term);
        
        if (empty($term)) {
            return;
        }
        
        $query->where(function ($q) use ($term) {
            // Search in worker profile name fields
            $q->whereRaw("first_name ILIKE ?", ["%{$term}%"])
              ->orWhereRaw("last_name ILIKE ?", ["%{$term}%"])
              ->orWhereRaw("(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '')) ILIKE ?", ["%{$term}%"])
              // Search in worker profile fields
              ->orWhere('nationality', 'ILIKE', "%{$term}%")
              ->orWhere('education', 'ILIKE', "%{$term}%")
              ->orWhere('country_of_residence', 'ILIKE', "%{$term}%")
              ->orWhere('profession', 'ILIKE', "%{$term}%")
              ->orWhere('worker_type', 'ILIKE', "%{$term}%")
              ->orWhere('specialization', 'ILIKE', "%{$term}%")
              ->orWhere('course', 'ILIKE', "%{$term}%")
              ->orWhere('highest_education', 'ILIKE', "%{$term}%")
              ->orWhere('institute_location', 'ILIKE', "%{$term}%")
              ->orWhere('bio', 'ILIKE', "%{$term}%")
              // Search in user fields
              ->orWhereHas('user', function ($userQuery) use ($term) {
                  $userQuery->where('name', 'ILIKE', "%{$term}%")
                           ->orWhere('email', 'ILIKE', "%{$term}%");
              })
              // Search in skills (JSON array)
              ->orWhere(function ($skillQuery) use ($term) {
                  $skillQuery->whereJsonContains('skills', $term)
                            ->orWhereJsonContains('keyskills', $term)
                            ->orWhereJsonContains('languages', $term);
              });
        });
    }
    
    /**
     * Apply simple search (no boolean operators).
     */
    private function applySimpleSearch($query, string $term): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(function ($q) use ($term) {
            $this->applyTermSearch($q, $term);
        });
    }
}


