<?php
/**
 * SMSVAR API quick start: buy a number, wait for the SMS code, then finish or cancel the order.
 *
 * Usage (PHP 7.4+):
 *   export SMSVAR_API_KEY="your-api-key"
 *   php quickstart.php                         # list platforms and their category_id
 *   php quickstart.php CATEGORY_ID MAX_PRICE   # e.g. 3 40 = WhatsApp, at most 40 TRY
 *
 * Docs: https://smsvar.com/en/sms-verification-api
 * This script buys a real number with your balance after you confirm.
 * With SMSVAR_API_KEY=sandbox nothing is charged: the number is fictional and a code arrives after about 15 seconds.
 */

define('BASE', getenv('SMSVAR_API_BASE') ?: 'https://smsvar.com/api/');
const WAIT_SECONDS = 300; // cancel if no code arrives within 5 minutes (cancelling is allowed from minute 2 to 10)
const POLL_SECONDS = 5;

function api(string $path, array $query = []): array
{
    $query['lang'] = 'en';
    $context = stream_context_create(['http' => [
        'header' => "User-Agent: smsvar-quickstart/1.0\r\n",
        'timeout' => 40,
        'ignore_errors' => true, // read the JSON body of HTTP 403 responses too
    ]]);
    $body = @file_get_contents(BASE . $path . '?' . http_build_query($query), false, $context);
    if ($body === false) {
        fail('Request failed, check your connection and try again.');
    }
    $data = json_decode($body, true);
    return is_array($data) ? $data : [];
}

function fail(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

if ($argc < 3) {
    echo "Platforms (category_id  name):\n";
    foreach (array_slice(api('getCategories'), 0, 30) as $c) {
        printf("  %6s  %s\n", $c['id'], $c['name']);
    }
    echo "\nUsage: php quickstart.php CATEGORY_ID MAX_PRICE\n";
    exit(0);
}

$key = trim((string) getenv('SMSVAR_API_KEY'));
if ($key === '') {
    fail('Set SMSVAR_API_KEY first (Profile page of the panel).');
}
if (!ctype_digit($argv[1]) || !is_numeric($argv[2])) {
    fail('CATEGORY_ID must be a number and MAX_PRICE a price like 40 or 39.90.');
}
$categoryId = (int) $argv[1];
$maxPrice = (float) $argv[2];

$balance = api("$key/getBalance");
if (isset($balance['error'])) {
    fail($balance['message'] ?? $balance['error']);
}
printf("Balance: %s TRY\n", $balance['balance']);

$countries = array_values(array_filter(
    api("getServicesLive/$categoryId"),
    fn (array $c): bool => (int) ($c['stock'] ?? 0) > 0
));
if (!$countries) {
    fail('No country is in stock for this platform right now.');
}
// Recommended countries first (1 is best), then the cheapest.
usort($countries, fn (array $a, array $b): int =>
    [$a['recommended'] ?? PHP_INT_MAX, (float) $a['price']] <=> [$b['recommended'] ?? PHP_INT_MAX, (float) $b['price']]);
$choice = $countries[0];
$price = (float) $choice['price'];
printf("Country: %s (service_id %s), %.2f TRY, stock %d\n", $choice['name'], $choice['id'], $price, $choice['stock']);
if ($price > $maxPrice) {
    fail(sprintf('The price is above your limit of %.2f TRY.', $maxPrice));
}

echo 'Buy this number? [y/N] ';
if (strtolower(trim((string) fgets(STDIN))) !== 'y') {
    exit(0);
}

$order = api("$key/getNumber/{$choice['id']}", ['max_price' => $maxPrice]);
if (empty($order['success'])) {
    fail($order['message'] ?? $order['error'] ?? 'Could not get a number.');
}
$orderId = $order['number_id'];
printf("Number: +%s (order %d)\n", $order['number'], $orderId);

$started = time();
while (time() - $started < WAIT_SECONDS) {
    sleep(POLL_SECONDS);
    $sms = api("$key/getMessage/$orderId");
    if (($sms['status'] ?? 0) === 1) {
        echo "Code: {$sms['code']}\n";
        api("$key/finishActivation/$orderId");
        exit(0);
    }
    if (($sms['status'] ?? 0) === -1) {
        fail('The order was cancelled or expired; the price went back to your balance.');
    }
}

$result = api("$key/cancelNumber/$orderId");
echo ($result['message'] ?? $result['error'] ?? 'Cancel request sent.') . PHP_EOL;
