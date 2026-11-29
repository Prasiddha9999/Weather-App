<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header("Access-Control-Allow-Headers: X-Requested-With");
header('Content-Type: application/json');
date_default_timezone_set('Asia/Kathmandu');

// API key for OpenWeatherMap
$apiKey = getenv('OPENWEATHER_API_KEY') ?: '';

// Determine the action based on the request
$action = isset($_GET['action']) ? $_GET['action'] : 'weather';

// Handle different actions
switch ($action) {
    case 'suggestions':
        getCitySuggestions();
        break;
    case 'weather':
    default:
        getWeatherData();
        break;
}

/**
 * Get city suggestions based on search term
 */
function getCitySuggestions() {
    // Get search term from request
    $term = isset($_GET['term']) ? trim($_GET['term']) : '';
    
    // If search term is less than 2 characters, return empty array
    if (strlen($term) < 2) {
        echo json_encode([]);
        exit;
    }
    
    // List of common cities with Bournemouth at the top
    $commonCities = [
        "Bournemouth", // Always include Bournemouth at the top
        "London", "New York", "Paris", "Tokyo", "Sydney", 
        "Berlin", "Rome", "Madrid", "Moscow", "Beijing",
        "Dubai", "Mumbai", "Toronto", "Los Angeles", "Chicago",
        "Amsterdam", "Barcelona", "Singapore", "Hong Kong", "Istanbul",
        "Bangkok", "Seoul", "Cairo", "Delhi", "Rio de Janeiro",
        "San Francisco", "Boston", "Las Vegas", "Miami", "Seattle",
        "Vancouver", "Montreal", "Mexico City", "Buenos Aires", "Lima",
        "Santiago", "Sao Paulo", "Lisbon", "Vienna", "Prague",
        "Budapest", "Athens", "Copenhagen", "Stockholm", "Oslo",
        "Helsinki", "Warsaw", "Brussels", "Dublin", "Edinburgh",
        "Manchester", "Birmingham", "Liverpool", "Glasgow", "Zurich",
        "Geneva", "Milan", "Naples", "Florence", "Venice",
        "Munich", "Frankfurt", "Hamburg", "Cologne", "Stuttgart"
    ];
    
    // Filter cities based on search term
    $filteredCities = array_filter($commonCities, function($city) use ($term) {
        return stripos($city, $term) !== false;
    });
    
    // Always include Bournemouth if it's not already in the results and the term matches
    $hasBournemouth = false;
    foreach ($filteredCities as $city) {
        if (strtolower($city) === 'bournemouth') {
            $hasBournemouth = true;
            break;
        }
    }
    
    // If Bournemouth is not in the results and the term is at least partially matching
    if (!$hasBournemouth && stripos('bournemouth', $term) !== false) {
        $filteredCities = ['Bournemouth' => 'Bournemouth'] + $filteredCities;
    }
    
    // Limit to 10 suggestions
    $cities = array_slice($filteredCities, 0, 10);
    
    // Return city suggestions as JSON
    echo json_encode(array_values($cities));
    exit;
}

/**
 * Get weather data for a city
 */
function getWeatherData() {
    global $apiKey;
    
    // Get city from request, default to Bournemouth if not provided
    $city = isset($_GET['city']) ? trim($_GET['city']) : 'Bournemouth';
    
    // If city is empty, use default
    if (empty($city)) {
        $city = 'Bournemouth';
    }
    
    // Log the request for debugging
    error_log("Weather API request for city: " . $city);
    
    // Fetch data from OpenWeatherMap API
    $apiResponse = fetchWeatherData($city, $apiKey);
    
    // Log the API response for debugging
    error_log("API Response for " . $city . ": HTTP Code " . $apiResponse['httpCode'] . ", Error: " . $apiResponse['error']);
    
    // If API request failed, handle errors
    if ($apiResponse['error'] || $apiResponse['httpCode'] != 200) {
        // For 404 errors, it's likely a city not found
        if ($apiResponse['httpCode'] == 404) {
            echo json_encode([
                [
                    "error" => "City not found: " . $city . ". Please check the spelling and try again.",
                    "details" => [
                        "httpCode" => $apiResponse['httpCode'],
                        "error" => $apiResponse['error']
                    ]
                ]
            ]);
            exit;
        }
        
        // Only try fallback if the current city is not Bournemouth
        if (strtolower($city) !== 'bournemouth') {
            error_log("Trying fallback to Bournemouth");
            $apiResponse = fetchWeatherData('Bournemouth', $apiKey);
            
            // If still failed, return error
            if ($apiResponse['error'] || $apiResponse['httpCode'] != 200) {
                error_log("Fallback to Bournemouth also failed");
                echo json_encode([["error" => "Weather service unavailable. Please try again later."]]);
                exit;
            }
        } else {
            error_log("Weather service unavailable for Bournemouth");
            echo json_encode([["error" => "Weather service unavailable. Please try again later."]]);
            exit;
        }
    }
    
    // Decode the JSON response
    $json = json_decode($apiResponse['response'], true);
    
    // Check if the API returned valid data
    if (!isset($json['weather']) || !isset($json['main'])) {
        echo json_encode([["error" => "Invalid response from weather service."]]);
        exit;
    }
    
    // Format the data for our app
    $weather_description = $json['weather'][0]['description'];
    $weather_temperature = $json['main']['temp'];
    $weather_wind = $json['wind']['speed'];
    $weather_when = gmdate("Y-m-d\TH:i:s\Z"); // Use current time in ISO format
    $weather_pressure = $json['main']['pressure'];
    $weather_humidity = $json['main']['humidity'];
    $weather_main = $json['weather'][0]['main'];
    $weather_temp_min = $json['main']['temp_min'];
    $weather_temp_max = $json['main']['temp_max'];
    $weather_icon = $json['weather'][0]['icon'];
    $city_name = $json['name']; // Use the city name returned by the API
    $timestamp = time(); // Current Unix timestamp
    
    // Return the formatted data
    $results = [[
        "weather_description" => $weather_description,
        "weather_temperature" => $weather_temperature,
        "weather_wind" => $weather_wind,
        "weather_when" => $weather_when,
        "weather_pressure" => $weather_pressure,
        "weather_humidity" => $weather_humidity,
        "weather_main" => $weather_main,
        "weather_temp_min" => $weather_temp_min,
        "weather_temp_max" => $weather_temp_max,
        "weather_icon" => $weather_icon,
        "city" => $city_name,
        "timestamp" => $timestamp, // Add current timestamp
        "fresh_data" => true // Flag to indicate this is fresh data
    ]];
    
    echo json_encode($results);
    exit;
}

/**
 * Fetch data from OpenWeatherMap API using cURL
 */
function fetchWeatherData($city, $apiKey) {
    $url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($city) . "&appid=" . $apiKey;
    
    // Initialize cURL session
    $ch = curl_init();
    
    // Set cURL options
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    // Execute cURL session and get the response
    $response = curl_exec($ch);
    
    // Check for cURL errors
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    // Close cURL session
    curl_close($ch);
    
    // Return the response data
    return [
        'response' => $response,
        'error' => $error,
        'httpCode' => $httpCode
    ];
}
?>
