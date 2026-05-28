<?php

/**
 * Beautiful and modern debug dump helper
 */
function dd($data) {
    // Internal recursive formatter
    $dump_value = function($value, $indent = 0) use (&$dump_value) {
        if ($value === null) {
            return '<span style="color: #fab387; font-weight: bold; opacity: 0.85;">null</span>';
        }
        
        if (is_bool($value)) {
            $color = $value ? '#a6e3a1' : '#f38ba8'; // green for true, red for false
            return '<span style="color: ' . $color . '; font-weight: bold;">' . ($value ? 'true' : 'false') . '</span>';
        }
        
        if (is_int($value) || is_float($value)) {
            return '<span style="color: #fab387;">' . $value . '</span>'; // peach
        }
        
        if (is_string($value)) {
            $escaped = htmlspecialchars($value);
            return '<span style="color: #a6e3a1;">\'' . $escaped . '\'</span>'; // green
        }
        
        if ($value instanceof Closure) {
            $ref = new ReflectionFunction($value);
            $params = [];
            foreach ($ref->getParameters() as $p) {
                $paramStr = '';
                if ($p->hasType()) {
                    $paramStr .= '<span style="color: #f9e2af;">' . $p->getType() . '</span> ';
                }
                if ($p->isPassedByReference()) {
                    $paramStr .= '<span style="color: #f38ba8;">&</span>';
                }
                $paramStr .= '<span style="color: #cdd6f4;">$' . $p->getName() . '</span>';
                if ($p->isOptional()) {
                    try {
                        $default = $p->getDefaultValue();
                        $paramStr .= ' = <span style="color: #fab387;">' . var_export($default, true) . '</span>';
                    } catch (Exception $e) {
                        $paramStr .= ' = <span style="color: #fab387;">?</span>';
                    }
                }
                $params[] = $paramStr;
            }
            $file = basename($ref->getFileName());
            $line = $ref->getStartLine();
            
            return '<span style="color: #cba6f7;">fn</span>(' . implode(', ', $params) . ') <span style="color: #585b70; font-style: italic;">// ' . $file . ':' . $line . '</span>';
        }
        
        if (is_object($value)) {
            $className = get_class($value);
            $ref = new ReflectionClass($value);
            $props = $ref->getProperties();
            
            $result = '<span style="color: #89b4fa; font-weight: bold;">' . $className . '</span> {';
            if (empty($props)) {
                $result .= '}';
                return $result;
            }
            
            $result .= "\n";
            $nextIndent = $indent + 4;
            $spaces = str_repeat(' ', $nextIndent);
            
            foreach ($props as $prop) {
                $prop->setAccessible(true);
                $name = $prop->getName();
                
                // Show visibility
                $vis = 'public';
                if ($prop->isPrivate()) {
                    $vis = 'private';
                } elseif ($prop->isProtected()) {
                    $vis = 'protected';
                }
                
                try {
                    $val = $prop->getValue($value);
                    $valStr = $dump_value($val, $nextIndent);
                } catch (Exception $e) {
                    $valStr = '<span style="color: #f38ba8; font-style: italic;">Uninitialized</span>';
                }
                
                $result .= $spaces . '<span style="color: #94e2d5; font-size: 11px; opacity: 0.8;">' . $vis . '</span> ';
                $result .= '<span style="color: #89dceb;">$' . $name . '</span> = ';
                $result .= $valStr . ",\n";
            }
            $result .= str_repeat(' ', $indent) . "}";
            return $result;
        }
        
        if (is_array($value)) {
            if (empty($value)) {
                return '<span style="color: #cdd6f4;">[]</span>';
            }
            
            $result = "[\n";
            $nextIndent = $indent + 4;
            $spaces = str_repeat(' ', $nextIndent);
            
            $keys = array_keys($value);
            $isSequential = ($keys === range(0, count($value) - 1));
            
            foreach ($value as $k => $v) {
                $result .= $spaces;
                if (!$isSequential) {
                    $formattedKey = is_string($k) ? '<span style="color: #89dceb;">\'' . htmlspecialchars($k) . '\'</span>' : '<span style="color: #fab387;">' . $k . '</span>';
                    $result .= $formattedKey . ' =&gt; ';
                }
                $result .= $dump_value($v, $nextIndent) . ",\n";
            }
            
            $result .= str_repeat(' ', $indent) . "]";
            return $result;
        }
        
        return htmlspecialchars(var_export($value, true));
    };

    // Find the caller source info
    $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
    $callerFile = isset($trace[0]['file']) ? basename($trace[0]['file']) : 'unknown';
    $callerPath = isset($trace[0]['file']) ? $trace[0]['file'] : '';
    $callerLine = isset($trace[0]['line']) ? $trace[0]['line'] : 'unknown';

    // Output formatted block
    echo '<div style="background-color: #1e1e2e; color: #cdd6f4; padding: 20px; margin: 20px; border-radius: 12px; border: 1px solid #313244; font-family: \'JetBrains Mono\', \'Fira Code\', Menlo, Monaco, Consolas, monospace; font-size: 13px; line-height: 1.6; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3), 0 4px 6px -4px rgba(0, 0, 0, 0.3); overflow-x: auto; text-align: left;">';
    echo '<div style="font-family: system-ui, -apple-system, sans-serif; font-size: 11px; color: #a6adc8; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #313244; display: flex; justify-content: space-between; align-items: center; gap: 20px;">';
    echo '<span>Dumped from <strong>' . htmlspecialchars($callerFile) . ':' . $callerLine . '</strong></span>';
    echo '<span style="color: #585b70; font-size: 10px; font-family: monospace; word-break: break-all;">' . htmlspecialchars($callerPath) . '</span>';
    echo '</div>';
    echo '<pre style="margin: 0; padding: 0; font-family: inherit; background: transparent; border: none; overflow: visible;">';
    echo $dump_value($data);
    echo '</pre>';
    echo '</div>';
    die();
}