<?php
/**
 * SweetCrumbs Bakery - Rajkot Delivery Address Validation & Geocoding Service
 */

if (!function_exists('calculateDistanceKm')) {
    function calculateDistanceKm($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371; // Earth radius in km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}

if (!function_exists('reverseGeocodeLocation')) {
    function reverseGeocodeLocation($lat, $lon) {
        $lat = floatval($lat);
        $lon = floatval($lon);

        if ($lat == 0 || $lon == 0) {
            return [
                'valid' => false,
                'message' => 'Invalid GPS coordinates.',
                'address' => null
            ];
        }

        // Rajkot City Center: 22.3039° N, 70.8022° E
        $rajkotLat = 22.3039;
        $rajkotLon = 70.8022;
        $dist = calculateDistanceKm($rajkotLat, $rajkotLon, $lat, $lon);

        // Rajkot urban delivery boundary: ~22 km radius
        if ($dist > 22.0) {
            return [
                'valid' => false,
                'message' => 'Sorry, SweetCrumbs delivers only within Rajkot. Your current location is outside our delivery area.',
                'distance_km' => round($dist, 1),
                'address' => null
            ];
        }

        // Call OpenStreetMap Nominatim reverse geocoding
        $url = "https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat={$lat}&lon={$lon}";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'SweetCrumbsBakeryApp/1.0 (contact@sweetcrumbs.com)');
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            if (!empty($data) && isset($data['address'])) {
                $addr = $data['address'];
                $city = strtolower($addr['city'] ?? $addr['town'] ?? $addr['village'] ?? '');
                $county = strtolower($addr['county'] ?? '');

                // Disallow outside municipalities/talukas
                $disallowed = ['gondal', 'morbi', 'jamnagar', 'ahmedabad', 'bhavnagar', 'kotda sangani', 'lodhika'];
                if (in_array($city, $disallowed) || in_array($county, ['gondal taluka', 'morbi taluka', 'jamnagar taluka'])) {
                    return [
                        'valid' => false,
                        'message' => 'Sorry, SweetCrumbs delivers only within Rajkot. Your current location is outside our delivery area.',
                        'distance_km' => round($dist, 1),
                        'address' => null
                    ];
                }

                // Construct a clean, readable street address
                $parts = [];
                if (!empty($addr['house_number'])) $parts[] = $addr['house_number'];
                if (!empty($addr['building'])) $parts[] = $addr['building'];
                if (!empty($addr['road'])) $parts[] = $addr['road'];
                if (!empty($addr['suburb'])) $parts[] = $addr['suburb'];
                elseif (!empty($addr['neighbourhood'])) $parts[] = $addr['neighbourhood'];
                elseif (!empty($addr['residential'])) $parts[] = $addr['residential'];

                $parts[] = 'Rajkot';
                if (!empty($addr['state'])) $parts[] = $addr['state'];
                if (!empty($addr['postcode'])) $parts[] = $addr['postcode'];

                $formatted = implode(', ', array_unique($parts));
                if (empty($formatted) || strlen($formatted) < 10) {
                    $formatted = $data['display_name'] ?? 'Rajkot, Gujarat';
                }

                return [
                    'valid' => true,
                    'message' => 'Valid location within Rajkot.',
                    'distance_km' => round($dist, 1),
                    'address' => $formatted
                ];
            }
        }

        // Graceful fallback if geocoding service times out but coords are within 22km of Rajkot
        return [
            'valid' => true,
            'message' => 'Valid location within Rajkot.',
            'distance_km' => round($dist, 1),
            'address' => "Rajkot, Gujarat (GPS: " . round($lat, 4) . ", " . round($lon, 4) . ")"
        ];
    }
}

if (!function_exists('validateDeliveryAddress')) {
    function validateDeliveryAddress($address) {
        $raw = trim($address ?? '');
        if (empty($raw)) {
            return ['valid' => false, 'message' => 'Delivery address is required.'];
        }

        // 1. Outside cities/towns check - must reject immediately
        $disallowedCities = [
            'ahmedabad', 'jamnagar', 'morbi', 'bhavnagar', 'surat', 'vadodara',
            'baroda', 'junagadh', 'porbandar', 'amreli', 'surendranagar',
            'bhuj', 'kutch', 'gandhinagar', 'anand', 'nadiad', 'bharuch',
            'navsari', 'valsad', 'mehsana', 'patan', 'palanpur', 'botad',
            'somnath', 'veraval', 'dwarka', 'mumbai', 'delhi', 'pune', 'bangalore'
        ];
        $citiesPattern = implode('|', $disallowedCities);

        // Outside city name not directly followed by a road/highway/bypass/chowk
        if (preg_match('/\b(' . $citiesPattern . ')\b(?!\s*(road|highway|bypass|cross|circle|chowk|station|flyover|bridge))/i', $raw)) {
            return [
                'valid' => false,
                'message' => 'Sorry, SweetCrumbs currently delivers only within Rajkot.'
            ];
        }

        // Specifically handle Gondal (Gondal Road is allowed, Gondal city/town is rejected)
        if (preg_match('/\bgondal\b(?!\s*(road|highway|bypass|cross|circle|chowk|flyover|bridge))/i', $raw)) {
            return [
                'valid' => false,
                'message' => 'Sorry, SweetCrumbs currently delivers only within Rajkot.'
            ];
        }

        // 2. Minimum length check
        if (strlen($raw) < 6) {
            return [
                'valid' => false,
                'message' => 'Please enter a complete delivery address with house/flat number and street or area.'
            ];
        }

        // 3. Disallow simply typing "Rajkot" or generic strings alone
        $clean = strtolower(trim(preg_replace('/[^\w\s]/', ' ', $raw)));
        $clean = preg_replace('/\s+/', ' ', $clean);
        $genericPatterns = [
            'rajkot',
            'rajkot city',
            'rajkot gujarat',
            'rajkot gujarat india',
            'rajkot india',
            'city rajkot',
            'gujarat rajkot',
            'in rajkot'
        ];
        if (in_array($clean, $genericPatterns)) {
            return [
                'valid' => false,
                'message' => 'Please provide a complete delivery address including house/flat number, street, or area in Rajkot, not just the city name.'
            ];
        }

        // 4. Non-Rajkot pincode check
        if (preg_match('/\b([1-9][0-9]{5})\b/', $raw, $pincodeMatch)) {
            $pincode = $pincodeMatch[1];
            // Rajkot city delivery pincodes start with 3600xx (e.g. 360001 - 360007, 360020+)
            if (substr($pincode, 0, 4) !== '3600') {
                return [
                    'valid' => false,
                    'message' => 'Sorry, SweetCrumbs currently delivers only within Rajkot. (Pincode ' . $pincode . ' is outside our delivery area)'
                ];
            }
        }

        // 5. Check for valid Rajkot areas or mention of Rajkot with complete street details
        $rajkotAreas = [
            'rajkot',
            'kalawad', 'kalavad', 'kalwad', 'kalvad',
            'raiya', 'rayya',
            'university',
            '150 feet ring', '150 ft ring', '150 ring', '150ft ring', 'ring road',
            'mavdi', 'mavadi',
            'nana mava', 'nanamava',
            'mota mava', 'motamava',
            'gondal road',
            'amin marg',
            'dhebar', 'dhebar road',
            'tagore road',
            'yagnik', 'yagnik road',
            'kotecha',
            'indira circle',
            'madhapar', 'madhpar',
            'pedak', 'pedak road',
            'kuvadva', 'kuvadava',
            'bhaktinagar', 'bhakti nagar',
            'aji gidc',
            'metoda', 'metoda gidc',
            'saurashtra university',
            'sadhu vaswani', 'sadhuvaswani',
            'race course', 'racecourse',
            'jubilee',
            'dharmendra',
            'limda chowk',
            'trikon baug', 'trikonbag',
            'palace road',
            'astron',
            'kisanpara', 'kisan para',
            'panchayat nagar', 'panchayatnagar',
            'pushkardham',
            'ayodhya chowk',
            'shital park', 'shitalpark',
            'sterling',
            'girnar',
            'akshar marg',
            'swaminarayan',
            'sorathiyawadi',
            'chandreshnagar', 'chandresh nagar',
            'gandhigram', 'gandhi gram',
            'railnagar', 'rail nagar',
            'popatpara', 'popat para',
            'sant kabir', 'santkabir',
            'anand nagar', 'anandnagar',
            'kothariya', 'kotharia'
        ];

        $hasRajkotArea = false;
        foreach ($rajkotAreas as $area) {
            if (stripos($raw, $area) !== false) {
                $hasRajkotArea = true;
                break;
            }
        }

        // If it doesn't match our hardcoded list, do a quick Nominatim forward geocoding check
        if (!$hasRajkotArea) {
            $url = "https://nominatim.openstreetmap.org/search?format=jsonv2&q=" . urlencode($raw . ', Rajkot, Gujarat');
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'SweetCrumbsBakeryApp/1.1 (contact@sweetcrumbs.com)');
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $response) {
                $data = json_decode($response, true);
                if (!empty($data) && isset($data[0])) {
                    // Check if the returned result is actually in Rajkot
                    $lat = floatval($data[0]['lat']);
                    $lon = floatval($data[0]['lon']);
                    // Rajkot City Center
                    $rajkotLat = 22.3039;
                    $rajkotLon = 70.8022;
                    // Formula for distance in km
                    $earthRadius = 6371;
                    $dLat = deg2rad($lat - $rajkotLat);
                    $dLon = deg2rad($lon - $rajkotLon);
                    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($rajkotLat)) * cos(deg2rad($lat)) * sin($dLon / 2) * sin($dLon / 2);
                    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
                    $dist = $earthRadius * $c;

                    if ($dist <= 25.0) {
                        $hasRajkotArea = true; // Validated via geocoding!
                    }
                }
            }
        }

        if (!$hasRajkotArea) {
            return [
                'valid' => false,
                'message' => 'Sorry, SweetCrumbs currently delivers only within Rajkot. Please include a valid Rajkot area or street address.'
            ];
        }

        return ['valid' => true, 'message' => 'Valid Rajkot delivery address.'];
    }
}

// Handle AJAX requests
if (isset($_GET['action']) || isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    if ($action === 'reverse_geocode') {
        $lat = $_POST['lat'] ?? $_GET['lat'] ?? null;
        $lon = $_POST['lon'] ?? $_GET['lon'] ?? null;
        if ($lat === null || $lon === null) {
            echo json_encode(['valid' => false, 'message' => 'Latitude and longitude are required.']);
            exit;
        }
        $result = reverseGeocodeLocation($lat, $lon);
        echo json_encode($result);
        exit;
    }

    if ($action === 'validate_address') {
        $address = $_POST['address'] ?? $_GET['address'] ?? '';
        $result = validateDeliveryAddress($address);
        echo json_encode($result);
        exit;
    }

    echo json_encode(['valid' => false, 'message' => 'Unknown action.']);
    exit;
}
