<?php
require_once 'admin/config/dbcon.php';
session_start();

// Prefill data from logged-in user's profile
$prefill = [
	'firstName' => '',
	'lastName' => '',
	'email' => '',
	'phone' => '',
	'street' => '',
	'barangay' => '',
	'apartment' => '',
	'city' => '',
	'province' => '',
	'postal' => '',
	'country' => '',
	'fullAddress' => ''
];

function pp_user_has_column(mysqli $conn, string $column): bool {
	try {
		$col = $conn->real_escape_string($column);
		$sql = "SHOW COLUMNS FROM `users` LIKE '" . $col . "'";
		if ($res = $conn->query($sql)) {
			$row = $res->fetch_assoc();
			$res->free();
			return (bool)$row;
		}
		return false;
	} catch (Throwable $e) { return false; }
}

if (isset($_SESSION['user_id'])) {
	$user_id = (int)$_SESSION['user_id'];
	// Detect available columns
	$HAS_FIRST = pp_user_has_column($conn, 'first_name');
	$HAS_LAST = pp_user_has_column($conn, 'last_name');
	$HAS_CONTACT = pp_user_has_column($conn, 'contact');
	$HAS_ADDRESS = pp_user_has_column($conn, 'address');
	$HAS_APARTMENT = pp_user_has_column($conn, 'apartment');
	$HAS_STREET = pp_user_has_column($conn, 'street');
	$HAS_BARANGAY = pp_user_has_column($conn, 'barangay');
	$HAS_CITY = pp_user_has_column($conn, 'city');
	$HAS_PROVINCE = pp_user_has_column($conn, 'province');
	$HAS_POSTAL = pp_user_has_column($conn, 'postal');

	$selectCols = ['Id', 'Email'];
	if ($HAS_FIRST) $selectCols[] = 'first_name';
	if ($HAS_LAST) $selectCols[] = 'last_name';
	if ($HAS_CONTACT) $selectCols[] = 'contact';
	if ($HAS_ADDRESS) $selectCols[] = 'address';
	if ($HAS_APARTMENT) $selectCols[] = 'apartment';
	if ($HAS_STREET) $selectCols[] = 'street';
	if ($HAS_BARANGAY) $selectCols[] = 'barangay';
	if ($HAS_CITY) $selectCols[] = 'city';
	if ($HAS_PROVINCE) $selectCols[] = 'province';
	if ($HAS_POSTAL) $selectCols[] = 'postal';

	$sql = 'SELECT ' . implode(', ', $selectCols) . ' FROM users WHERE Id = ? LIMIT 1';
	if ($stmt = $conn->prepare($sql)) {
		$stmt->bind_param('i', $user_id);
		if ($stmt->execute()) {
			$u = $stmt->get_result()->fetch_assoc();
			if ($u) {
				$prefill['firstName'] = $HAS_FIRST ? (string)($u['first_name'] ?? '') : '';
				$prefill['lastName'] = $HAS_LAST ? (string)($u['last_name'] ?? '') : '';
				$prefill['email'] = (string)($u['Email'] ?? '');
				$prefill['phone'] = $HAS_CONTACT ? (string)($u['contact'] ?? '') : '';

				// Structured address if available
				$prefill['apartment'] = $HAS_APARTMENT ? (string)($u['apartment'] ?? '') : '';
				$prefill['street'] = $HAS_STREET ? (string)($u['street'] ?? '') : '';
				$barangayVal = $HAS_BARANGAY ? (string)($u['barangay'] ?? '') : '';
				$prefill['city'] = $HAS_CITY ? (string)($u['city'] ?? '') : '';
				$prefill['province'] = $HAS_PROVINCE ? (string)($u['province'] ?? '') : '';
				$prefill['postal'] = $HAS_POSTAL ? (string)($u['postal'] ?? '') : '';

				// Override with external address from websys.users if available
				try {
					if ($sys = $conn->prepare('SELECT unit, street, barangay, city, province, postal FROM websys.users WHERE Id = ? LIMIT 1')) {
						$sys->bind_param('i', $user_id);
						if ($sys->execute()) {
							$sysRow = $sys->get_result()->fetch_assoc();
							if ($sysRow) {
								if (!empty($sysRow['unit'])) $prefill['apartment'] = (string)$sysRow['unit'];
								if (!empty($sysRow['street'])) $prefill['street'] = (string)$sysRow['street'];
								if (!empty($sysRow['barangay'])) $barangayVal = (string)$sysRow['barangay'];
								if (!empty($sysRow['city'])) $prefill['city'] = (string)$sysRow['city'];
								if (!empty($sysRow['province'])) $prefill['province'] = (string)$sysRow['province'];
								if (!empty($sysRow['postal'])) $prefill['postal'] = (string)$sysRow['postal'];
							}
						}
						$sys->close();
					}
				} catch (Throwable $e) { /* ignore if external schema not available */ }

				// If structured not present but address exists, parse address (apartment, street, barangay, city, province, postal)
				$needsParse = (!$HAS_STREET && !$HAS_APARTMENT && !$HAS_CITY && !$HAS_PROVINCE && !$HAS_POSTAL);
				if ($needsParse && $HAS_ADDRESS) {
					$addr = (string)($u['address'] ?? '');
					if ($addr !== '') {
						$parts = array_map('trim', array_filter(explode(',', $addr), function($v){ return $v !== ''; }));
						// Map left-to-right
						$map = [ 'apartment', 'street', 'barangay', 'city', 'province', 'postal' ];
						for ($i = 0; $i < count($parts) && $i < count($map); $i++) {
							$key = $map[$i];
							$prefill[$key] = $parts[$i];
						}
						$barangayVal = $prefill['barangay'] ?? '';
					}
				}

				// Save barangay into prefill for dedicated field on form
				$prefill['barangay'] = $barangayVal;

				// Default country (optional)
				$prefill['country'] = 'Philippines';

				// Compute fullAddress for display (merge Unit + Street without comma)
				$faParts = [];
				$apt = $HAS_APARTMENT ? (string)($u['apartment'] ?? '') : ($prefill['apartment'] ?? '');
				$str = $HAS_STREET ? (string)($u['street'] ?? '') : ($prefill['street'] ?? '');
				$brg = $prefill['barangay'] ?? $barangayVal;
				$cty = $HAS_CITY ? (string)($u['city'] ?? '') : ($prefill['city'] ?? '');
				$prov = $HAS_PROVINCE ? (string)($u['province'] ?? '') : ($prefill['province'] ?? '');
				$pos = $HAS_POSTAL ? (string)($u['postal'] ?? '') : ($prefill['postal'] ?? '');
				$firstLine = '';
				if ($apt !== '' && $str !== '') { $firstLine = trim($apt . ' ' . $str); }
				elseif ($apt !== '') { $firstLine = $apt; }
				elseif ($str !== '') { $firstLine = $str; }
				if ($firstLine !== '') $faParts[] = $firstLine;
				if ($brg !== '') $faParts[] = $brg;
				if ($cty !== '') $faParts[] = $cty;
				if ($prov !== '') $faParts[] = $prov;
				if ($pos !== '') $faParts[] = $pos;
				$prefill['fullAddress'] = implode(', ', $faParts);
			}
		}
		$stmt->close();
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<title>Checkout & Payment - Kyusi Esports Community</title>
	<meta content="width=device-width, initial-scale=1.0" name="viewport">

	<!-- Favicon -->
	<link href="img/favicon.ico" rel="icon">

	<!-- Google Web Fonts -->
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@500;600&display=swap" rel="stylesheet">

	<!-- Icon Font Stylesheet -->
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

	<!-- Libraries Stylesheet -->
	<link href="lib/animate/animate.min.css" rel="stylesheet">
	<link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

	<!-- Bootstrap & Template Stylesheet -->
	<link href="css/bootstrap.min.css" rel="stylesheet">
	<link href="css/style.css" rel="stylesheet">
	<link href="css/feedback.css" rel="stylesheet">

	<style>
		body {
			background: #f5f7fb;
		}

		.checkout-wrapper {
			max-width: 1200px;
			margin: 0 auto;
		}

		.section-card {
			border: none;
			border-radius: 18px;
			box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
			overflow: hidden;
			background: #fff;
		}

		.section-card .card-header {
			background: linear-gradient(135deg, #111827, #1f2937);
			color: #f9fafb;
			border-bottom: none;
			padding: 1.25rem 1.5rem;
		}

		.section-card .card-header h5 {
			margin: 0;
			font-size: 1.05rem;
			letter-spacing: 0.4px;
		}

		.section-card .card-body {
			padding: 1.75rem 1.5rem;
		}

		.form-floating > label {
			color: #6b7280;
		}

		.form-floating .form-control,
		.form-floating .form-select {
			border-radius: 12px;
			border: 1px solid #d1d5db;
		}

		.payment-options {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
			gap: 1rem;
		}

		.payment-option {
			position: relative;
			border: 1px solid #e5e7eb;
			border-radius: 16px;
			padding: 1.25rem;
			cursor: pointer;
			transition: all 0.25s ease;
			background: #fff;
		}

		.payment-option.active {
			border-color: #2563eb;
			box-shadow: 0 18px 35px rgba(37, 99, 235, 0.15);
		}

		.payment-option:hover {
			transform: translateY(-2px);
			border-color: #1d4ed8;
		}

		.payment-option input[type="radio"] {
			position: absolute;
			inset: 0;
			opacity: 0;
			cursor: pointer;
		}

		.payment-option-icon {
			width: 40px;
			height: 40px;
			border-radius: 10px;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			font-size: 1.25rem;
			margin-bottom: 0.75rem;
			color: #fff;
		}

		.payment-option-icon img,
		.payment-option-icon svg {
			max-width: 70%;
			max-height: 70%;
		}

		.icon-card { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
		.icon-wallet { background: linear-gradient(135deg, #ffffff); }
		.icon-maya { background: linear-gradient(135deg, #4ade80, #22c55e); }
		.icon-paypal { background: linear-gradient(135deg, #0ea5e9, #0284c7); }
		.icon-cod { background: linear-gradient(135deg, #f59e0b, #d97706); }

		.payment-option h6 {
			font-size: 1rem;
			margin-bottom: 0.35rem;
			color: #111827;
		}

		.payment-option p {
			font-size: 0.85rem;
			color: #6b7280;
			margin: 0;
		}

		.payment-panel {
			border: 1px solid #e5e7eb;
			border-radius: 16px;
			padding: 1.5rem;
			background: #f8fafc;
		}

		.summary-card {
			border-radius: 22px;
			border: none;
			padding: 2rem;
			background: linear-gradient(160deg, #0f172a 0%, #1f2937 70%, #111827 100%);
			color: #f9fafb;
			box-shadow: 0 24px 45px rgba(15, 23, 42, 0.4);
		}

		.summary-card h5 {
			font-weight: 600;
			letter-spacing: 0.5px;
		}

		.order-item {
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 0.75rem 0;
			border-bottom: 1px solid rgba(255, 255, 255, 0.08);
		}

		.order-item:last-child {
			border-bottom: none;
		}

		.order-item strong {
			color: #fff;
		}

		.order-items-list {
			max-height: 220px; /* slightly smaller to avoid excessive empty space */
			overflow-y: auto;
			margin-bottom: 1rem;
			padding-right: 0.25rem;
		}

		.order-items-list::-webkit-scrollbar {
			width: 6px;
		}

		.order-items-list::-webkit-scrollbar-thumb {
			background: rgba(255, 255, 255, 0.25);
			border-radius: 3px;
		}

		.summary-card .order-item.product-item {
			border-color: rgba(255, 255, 255, 0.05);
		}

		.summary-card .product-meta {
			display: block;
			color: rgba(249, 250, 251, 0.65);
			margin-top: 0.15rem;
		}



		.total-row {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-top: 1.5rem;
			padding-top: 1rem;
			border-top: 1px solid rgba(255, 255, 255, 0.12);
		}

		.place-order-btn {
			width: 100%;
			border-radius: 14px;
			padding: 1rem 1.25rem;
			font-size: 1rem;
			font-weight: 600;
			background: linear-gradient(135deg, #2563eb, #1d4ed8);
			border: none;
			transition: transform 0.2s ease, box-shadow 0.2s ease;
		}

		.place-order-btn:hover {
			transform: translateY(-1px);
			box-shadow: 0 15px 30px rgba(37, 99, 235, 0.35);
		}

		@media (max-width: 991px) {
			.summary-card {
				margin-top: 0.75rem;
			}
		}

		@media (max-width: 575px) {
			.payment-options {
				grid-template-columns: 1fr;
			}

			.section-card .card-body {
				padding: 1.25rem;
			}
		}
	</style>
</head>

<body>
	<!-- Spinner Start -->
	<div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
		<div class="spinner-grow text-primary" style="width: 3rem; height: 3rem;" role="status">
			<span class="sr-only">Loading...</span>
		</div>
	</div>
	<!-- Spinner End -->

	<?php include 'components/header.php'; ?>

	<div class="py-5">
		<div class="container checkout-wrapper">
			<div class="mb-4">
				<span class="badge bg-primary-subtle text-primary fw-semibold px-3 py-2 rounded-pill">Secure Checkout</span>
				<h1 class="mt-3" style="font-family: 'Oswald', sans-serif; letter-spacing: 1px; color: black;">Complete Your Order</h1>
				<p class="text-muted mb-0">Review your details, pick a payment method, and finalize your purchase with ease.</p>
			</div>

			<div class="row g-4">
				<div class="col-lg-7">
					<!-- Shipping details -->
					<div class="card section-card mb-4">
						<div class="card-header d-flex align-items-center justify-content-between">
							<h5 class="mb-0"><i class="bi bi-truck me-2"></i>Shipping Information</h5>
							<small class="text-light opacity-75">All fields marked * are required</small>
						</div>
						<div class="card-body">
							<form id="checkoutForm" novalidate>
								<div class="row g-3">
									<div class="col-md-6">
										<div class="form-floating">
											<input type="text" class="form-control" id="firstName" placeholder="First Name" value="<?= htmlspecialchars($prefill['firstName']) ?>" required>
											<label for="firstName">First Name *</label>
										</div>
									</div>
									<div class="col-md-6">
										<div class="form-floating">
											<input type="text" class="form-control" id="lastName" placeholder="Last Name" value="<?= htmlspecialchars($prefill['lastName']) ?>" required>
											<label for="lastName">Last Name *</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-floating">
											<input type="email" class="form-control" id="email" placeholder="Email Address" value="<?= htmlspecialchars($prefill['email']) ?>" required>
											<label for="email">Email Address *</label>
										</div>
									</div>
									<div class="col-md-6">
										<div class="form-floating">
											<input type="tel" class="form-control" id="phone" placeholder="Mobile Number" value="<?= htmlspecialchars($prefill['phone']) ?>" required>
											<label for="phone">Mobile Number *</label>
										</div>
									</div>
									<div class="col-md-6">
										<div class="form-floating">
											<select class="form-select" id="country" aria-label="Country" required>
												<option value="" disabled <?= $prefill['country'] === '' ? 'selected' : '' ?>>Select country</option>
												<option value="Philippines" <?= $prefill['country'] === 'Philippines' ? 'selected' : '' ?>>Philippines</option>
												<option value="United States" <?= $prefill['country'] === 'United States' ? 'selected' : '' ?>>United States</option>
												<option value="Singapore" <?= $prefill['country'] === 'Singapore' ? 'selected' : '' ?>>Singapore</option>
												<option value="Japan" <?= $prefill['country'] === 'Japan' ? 'selected' : '' ?>>Japan</option>
											</select>
											<label for="country">Country *</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-floating">
											<input type="text" class="form-control" id="street" placeholder="Street Address" value="<?= htmlspecialchars($prefill['street']) ?>" required>
											<label for="street">Street Address *</label>
										</div>
									</div>
									<div class="col-md-6">
										<div class="form-floating">
											<input type="text" class="form-control" id="barangay" placeholder="Barangay" value="<?= htmlspecialchars($prefill['barangay']) ?>" required>
											<label for="barangay">Barangay *</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-floating">
											<input type="text" class="form-control" id="apartment" placeholder="Unit / Apartment / Suite / Building" value="<?= htmlspecialchars($prefill['apartment']) ?>">
											<label for="apartment">Unit / Apartment / Suite / Building (optional)</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-floating">
											<textarea class="form-control" id="fullAddress" placeholder="Full Address" style="height: 100px" readonly><?= htmlspecialchars($prefill['fullAddress']) ?></textarea>
											<label for="fullAddress">Full Address (from profile)</label>
										</div>
									</div>
									<div class="col-md-6">
										<div class="form-floating">
											<input type="text" class="form-control" id="city" placeholder="City" value="<?= htmlspecialchars($prefill['city']) ?>" required>
											<label for="city">City *</label>
										</div>
									</div>
									<div class="col-md-3">
										<div class="form-floating">
											<input type="text" class="form-control" id="province" placeholder="Province" value="<?= htmlspecialchars($prefill['province']) ?>" required>
											<label for="province">Province *</label>
										</div>
									</div>
									<div class="col-md-3">
										<div class="form-floating">
											<input type="text" class="form-control" id="postal" placeholder="Postal Code" value="<?= htmlspecialchars($prefill['postal']) ?>" required>
											<label for="postal">Postal Code *</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-floating">
											<textarea class="form-control" placeholder="Order notes" id="orderNotes" style="height: 120px"></textarea>
											<label for="orderNotes">Notes about your order (optional)</label>
										</div>
									</div>
								</div>
							</form>
						</div>
					</div>

					<!-- Billing details -->
					<div class="card section-card mb-4">
						<div class="card-header d-flex align-items-center justify-content-between">
							<h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Billing Address</h5>
							<div class="form-check form-switch">
								<input class="form-check-input" type="checkbox" id="billingSameAsShipping" checked>
								<label class="form-check-label text-light" for="billingSameAsShipping">Same as shipping</label>
							</div>
						</div>
						<div class="card-body">
							<div class="row g-3" id="billingFields" style="display: none;">
								<div class="col-12">
									<div class="form-floating">
										<input type="text" class="form-control" id="bill_street" placeholder="Street Address" value="<?= htmlspecialchars($prefill['street']) ?>">
										<label for="bill_street">Street Address</label>
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-floating">
										<input type="text" class="form-control" id="bill_barangay" placeholder="Barangay" value="<?= htmlspecialchars($prefill['barangay']) ?>">
										<label for="bill_barangay">Barangay</label>
									</div>
								</div>
								<div class="col-12">
									<div class="form-floating">
										<input type="text" class="form-control" id="bill_apartment" placeholder="Unit / Apartment / Suite / Building" value="<?= htmlspecialchars($prefill['apartment']) ?>">
										<label for="bill_apartment">Unit / Apartment / Suite / Building (optional)</label>
									</div>
								</div>
								<div class="col-md-6">
									<div class="form-floating">
										<input type="text" class="form-control" id="bill_city" placeholder="City" value="<?= htmlspecialchars($prefill['city']) ?>">
										<label for="bill_city">City</label>
									</div>
								</div>
								<div class="col-md-3">
									<div class="form-floating">
										<input type="text" class="form-control" id="bill_province" placeholder="Province" value="<?= htmlspecialchars($prefill['province']) ?>">
										<label for="bill_province">Province</label>
									</div>
								</div>
								<div class="col-md-3">
									<div class="form-floating">
										<input type="text" class="form-control" id="bill_postal" placeholder="Postal Code" value="<?= htmlspecialchars($prefill['postal']) ?>">
										<label for="bill_postal">Postal Code</label>
									</div>
								</div>
							</div>
							<small class="text-muted">Billing address uses your profile details from websys.users unless you uncheck "Same as shipping".</small>
						</div>
					</div>

					<!-- Payment methods -->
					<div class="card section-card">
						<div class="card-header d-flex align-items-center justify-content-between">
							<h5 class="mb-0"><i class="bi bi-credit-card-2-front me-2"></i>Payment Method</h5>
							<small class="text-light opacity-75">Fully encrypted & secure</small>
						</div>
						<div class="card-body">
							<div class="payment-options mb-4">
								<label class="payment-option active" data-method="card">
									<input type="radio" name="payment_method" value="card" checked>
									<span class="payment-option-icon icon-card"><i class="bi bi-credit-card"></i></span>
									<h6>Credit / Debit Card</h6>
									<p>Visa, MasterCard, AmEx and JCB supported.</p>
								</label>

								<label class="payment-option" data-method="gcash">
									<input type="radio" name="payment_method" value="gcash">
									<span class="payment-option-icon icon-wallet">
										<img src="IMG2/GCASH.svg" alt="GCash logo" loading="lazy">
									</span>
									<h6>GCash</h6>
									<p>Pay instantly via QR or mobile number.</p>
								</label>

								<label class="payment-option" data-method="maya">
									<input type="radio" name="payment_method" value="maya">
									<span class="payment-option-icon icon-maya">
										<img src="IMG2/maya.jpg" alt="Maya logo" loading="lazy">
									</span>
									<h6>Maya</h6>
									<p>Log in to your Maya wallet to confirm payment.</p>
								</label>

								<label class="payment-option" data-method="paypal">
									<input type="radio" name="payment_method" value="paypal">
									<span class="payment-option-icon icon-paypal"><i class="fab fa-paypal"></i></span>
									<h6>PayPal</h6>
									<p>Secure checkout with your PayPal balance.</p>
								</label>

								<label class="payment-option" data-method="cod">
									<input type="radio" name="payment_method" value="cod">
									<span class="payment-option-icon icon-cod"><i class="bi bi-box-seam"></i></span>
									<h6>Cash on Delivery</h6>
									<p>Pay with cash when your order arrives.</p>
								</label>
							</div>

							<div id="paymentPanels" class="d-grid gap-3">
								<div class="payment-panel" data-method="card">
									<div class="row g-3">
										<div class="col-12">
											<label class="form-label fw-semibold">Card Number</label>
											<div class="input-group">
												<span class="input-group-text bg-white border-end-0"><i class="bi bi-credit-card"></i></span>
												<input type="text" class="form-control border-start-0" placeholder="1234 5678 9012 3456">
											</div>
										</div>
										<div class="col-md-4">
											<label class="form-label fw-semibold">Expiration</label>
											<input type="text" class="form-control" placeholder="MM / YY">
										</div>
										<div class="col-md-4">
											<label class="form-label fw-semibold">Security Code</label>
											<input type="text" class="form-control" placeholder="CVV">
										</div>
										<div class="col-md-4">
											<label class="form-label fw-semibold">Cardholder Name</label>
											<input type="text" class="form-control" placeholder="As shown on card">
										</div>
										<div class="col-12">
											<div class="form-check">
												<input class="form-check-input" type="checkbox" value="" id="saveCard">
												<label class="form-check-label" for="saveCard">
													Securely save card for next time
												</label>
											</div>
										</div>
									</div>
								</div>

								<div class="payment-panel d-none" data-method="gcash">
									<div class="d-flex align-items-start">
										<div class="me-3">
											<img src="IMG2/gcash-logo.png" alt="GCash" style="height: 48px;" onerror="this.style.display='none';">
										</div>
										<div>
											<h6 style="color:black;" class="fw-semibold mb-1">Pay via the GCash App</h6>
											<p class="text-muted mb-2">After placing your order, a QR code and reference number will be displayed. You will also receive the details via SMS/email.</p>
											<div class="bg-white border rounded-3 p-3 shadow-sm">
												<div class="d-flex align-items-center mb-2">
													<i class="bi bi-phone-vibrate fs-4 text-primary me-3"></i>
													<span class="fw-semibold">Step 1:</span>
													<span class="ms-2">Open the GCash App</span>
												</div>
												<div class="d-flex align-items-center mb-2">
													<i class="bi bi-qr-code-scan fs-4 text-primary me-3"></i>
													<span class="fw-semibold">Step 2:</span>
													<span class="ms-2">Scan the QR or enter the reference</span>
												</div>
												<div class="d-flex align-items-center">
													<i class="bi bi-check2-circle fs-4 text-primary me-3"></i>
													<span class="fw-semibold">Step 3:</span>
													<span class="ms-2">Confirm the amount and complete payment</span>
												</div>
											</div>
										</div>
									</div>
								</div>

								<div class="payment-panel d-none" data-method="maya">
									<div class="d-flex align-items-start">
										<div class="me-3">
											<img src="IMG2/maya.jpg" alt="Maya" style="height: 48px;" onerror="this.style.display='none';">
										</div>
										<div>
											<h6 style="color: black;" class="fw-semibold mb-1">Log in to your Maya account</h6>
											<p class="text-muted">You'll be redirected to Maya to approve the transaction securely. Once completed, you'll be brought back here automatically.</p>
											<ul class="mb-0 ps-3 text-muted">
												<li>Supports Maya wallet and virtual cards</li>
												<li>No additional processing fees</li>
											</ul>
										</div>
									</div>
								</div>

								<div class="payment-panel d-none" data-method="paypal">
									<div class="d-flex align-items-start">
										<div class="me-3">
											<img src="IMG2/paypal-logo.png" alt="PayPal" style="height: 42px;" onerror="this.style.display='none';">
										</div>
										<div>
											<h6 class="fw-semibold mb-1">Checkout with PayPal</h6>
											<p class="text-muted">Use your PayPal balance, linked cards, or bank accounts. You will sign in to PayPal to complete the payment securely.</p>
										</div>
									</div>
								</div>

								<div class="payment-panel d-none" data-method="cod">
									<div class="d-flex align-items-start">
										<div class="me-3">
											<i class="bi bi-house-door fs-1 text-warning"></i>
										</div>
										<div>
											<h6 class="fw-semibold mb-1">Cash on Delivery (COD)</h6>
											<p class="text-muted mb-2">Prepare the exact amount upon delivery. Our courier will contact you prior to arrival.</p>
											<ul class="mb-0 ps-3 text-muted">
												<li>Available for Metro Manila & select areas</li>
												<li>Maximum order amount ₱5,000 for COD</li>
												<li>Kindly ensure someone is present to receive the package</li>
											</ul>
										</div>
									</div>
								</div>
							</div>

							<div class="mt-4">
								<div class="form-check mb-2">
									<input class="form-check-input" type="checkbox" value="" id="paperless" checked>
									<label class="form-check-label" for="paperless">
										Email me digital receipts and order updates
									</label>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="col-lg-5">
					<div class="summary-card">
						<div class="d-flex align-items-center justify-content-between mb-4">
							<h5 class="mb-0">Order Summary</h5>
							<span class="badge bg-primary text-uppercase" id="orderItemBadge">0 items</span>
						</div>

						<div id="orderItemsContainer" class="order-items-list"></div>

						<div class="order-item">
							<div class="fw-semibold">Subtotal</div>
							<strong id="summarySubtotal">₱0.00</strong>
						</div>



						<div class="total-row">
							<div>
								<div class="text-uppercase text-muted small">Total</div>
								<div class="fs-4 fw-bold" id="summaryTotal">₱0.00</div>
							</div>
							<img src="IMG2/secure-badges.png" alt="Secure Payments" style="height: 42px;" onerror="this.style.display='none';">
						</div>

						<button type="button" class="btn btn-primary place-order-btn mt-4" id="placeOrderBtn">
							<span class="d-flex align-items-center justify-content-center">
								<i class="bi bi-lock-fill me-2"></i>
								Place Secure Order
							</span>
						</button>

						<div class="mt-3 text-center text-muted small">
							Your payment details are encrypted with industry-leading security.
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<?php include 'components/footer.php'; ?>
	<?php include 'components/feedback-modal.php'; ?>

	<a href="#" class="btn btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>

	<!-- JavaScript Libraries -->
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script src="lib/wow/wow.min.js"></script>
	<script src="lib/easing/easing.min.js"></script>
	<script src="lib/waypoints/waypoints.min.js"></script>
	<script src="lib/owlcarousel/owl.carousel.min.js"></script>

	<script src="js/main.js"></script>
	<script src="js/feedback.js"></script>

	<script>
		document.addEventListener('DOMContentLoaded', function() {
			var paymentOptions = document.querySelectorAll('.payment-option');
			var paymentPanels = document.querySelectorAll('.payment-panel');
			var placeOrderBtn = document.getElementById('placeOrderBtn');
			var checkoutForm = document.getElementById('checkoutForm');

			var orderItemsContainer = document.getElementById('orderItemsContainer');
			var orderItemBadge = document.getElementById('orderItemBadge');
			var subtotalEl = document.getElementById('summarySubtotal');
			// Tax and shipping rows removed; keep variables null-safe
			var taxEl = null;
			var shippingEl = null;
			var totalEl = document.getElementById('summaryTotal');
			// Fixed shipping configuration (options removed from UI)
			var DEFAULT_SHIPPING_METHOD = 'standard';

			var cartItems = [];
			// Tax hidden: set 0
			var taxRate = 0.0;
			var currentTotals = { subtotal: 0, tax: 0, shipping: 0, total: 0 };

			// Billing fields helpers
			const billingSameChk = document.getElementById('billingSameAsShipping');
			const billingFields = document.getElementById('billingFields');
			function setBillingVisibility() {
				if (!billingSameChk || !billingFields) return;
				billingFields.style.display = billingSameChk.checked ? 'none' : '';
			}
			function copyShippingToBilling() {
				if (!billingSameChk || !billingSameChk.checked) return;
				const id = v => document.getElementById(v)?.value || '';
				const set = (v, val) => { const el = document.getElementById(v); if (el) el.value = val; };
				set('bill_street', id('street'));
				set('bill_barangay', id('barangay'));
				set('bill_apartment', id('apartment'));
				set('bill_city', id('city'));
				set('bill_province', id('province'));
				set('bill_postal', id('postal'));
			}
			billingSameChk?.addEventListener('change', function(){ setBillingVisibility(); copyShippingToBilling(); });
			['street','barangay','apartment','city','province','postal'].forEach(fid => {
				const el = document.getElementById(fid);
				el?.addEventListener('input', copyShippingToBilling);
			});

			async function loadCartItems() {
				try {
					// Try to get cart data from sessionStorage first (from cart.php)
					const sessionData = sessionStorage.getItem('checkoutTotals');
					if (sessionData) {
						const checkoutData = JSON.parse(sessionData);
						if (checkoutData.items && checkoutData.items.length > 0) {
							cartItems = checkoutData.items.map(item => ({
								id: item.product_id,
								name: item.name,
								price: parseFloat(item.price),
								quantity: parseInt(item.quantity),
								variant: item.variant,
								image: item.image_path
							}));
							taxRate = checkoutData.taxRate || 0.10;
							return;
						}
					}

					// Fallback to loading from database
					const response = await fetch('ajax/cart_operations.php?action=get_cart');
					const data = await response.json();
					
					if (data.success && data.cart_items) {
						cartItems = data.cart_items.map(item => ({
							id: item.product_id,
							name: item.name,
							price: parseFloat(item.price),
							quantity: parseInt(item.quantity),
							variant: item.variant,
							image: item.image_path
						}));
					} else {
						cartItems = [];
					}
				} catch (error) {
					console.error('Error loading cart items:', error);
					cartItems = [];
				}
			}

			function loadTaxRate() {
				try {
					// Try sessionStorage first (from cart.php)
					const cachedTotals = sessionStorage.getItem('checkoutTotals');
					if (cachedTotals) {
						const totals = JSON.parse(cachedTotals);
						if (typeof totals.taxRate === 'number') {
							taxRate = totals.taxRate;
							return;
						}
					}
					
					// Fallback to localStorage
					const localTotals = localStorage.getItem('checkoutTotals');
					if (localTotals) {
						const totals = JSON.parse(localTotals);
						if (typeof totals.taxRate === 'number') {
							taxRate = totals.taxRate;
						}
					}
				} catch (error) {
					taxRate = 0.10;
				}
			}

			function ensureCartNotEmpty() {
				if (!cartItems.length) {
					alert('Your cart is empty. Please add items before checking out.');
					window.location.href = 'cart.php';
					return false;
				}
				return true;
			}

			function formatCurrency(value) {
				var amount = Number(value) || 0;
				return '₱' + amount.toLocaleString('en-PH', {
					minimumFractionDigits: 2,
					maximumFractionDigits: 2
				});
			}

			function renderOrderItems() {
				if (!orderItemsContainer) {
					return;
				}

				orderItemsContainer.innerHTML = '';
				var totalQuantity = 0;

				cartItems.forEach(function(item) {
					var quantity = Number(item.quantity) || 0;
					var price = Number(item.price) || 0;
					totalQuantity += quantity;

					var row = document.createElement('div');
					row.className = 'order-item product-item';

					var info = document.createElement('div');
					var title = document.createElement('div');
					title.className = 'fw-semibold';
					title.textContent = item.name || 'Product';

					var meta = document.createElement('small');
					meta.className = 'product-meta';
					let metaText = 'Qty: ' + quantity + ' · ' + formatCurrency(price) + ' each';
					if (item.variant) {
						metaText += ' · Variant: ' + item.variant;
					}
					meta.textContent = metaText;

					info.appendChild(title);
					info.appendChild(meta);

					var amount = document.createElement('strong');
					amount.textContent = formatCurrency(price * quantity);

					row.appendChild(info);
					row.appendChild(amount);

					orderItemsContainer.appendChild(row);
				});

				if (!orderItemsContainer.children.length) {
					var emptyMessage = document.createElement('p');
					emptyMessage.className = 'text-muted mb-0';
					emptyMessage.textContent = 'No items in your order yet.';
					orderItemsContainer.appendChild(emptyMessage);
				}

				if (orderItemBadge) {
					orderItemBadge.textContent = totalQuantity + ' item' + (totalQuantity === 1 ? '' : 's');
				}
			}

			// Shipping hidden: set cost to 0
			function getSelectedShippingCost() { return 0; }

			function updateTotals() {
				var subtotal = cartItems.reduce(function(sum, item) {
					var quantity = Number(item.quantity) || 0;
					var price = Number(item.price) || 0;
					return sum + (price * quantity);
				}, 0);

				var tax = 0;
				var shippingCost = 0;
				var total = subtotal + tax + shippingCost;

				if (subtotalEl) subtotalEl.textContent = formatCurrency(subtotal);
				if (taxEl) taxEl.textContent = formatCurrency(tax);
				if (shippingEl) shippingEl.textContent = formatCurrency(shippingCost);
				if (totalEl) totalEl.textContent = formatCurrency(total);

				currentTotals = {
					subtotal: subtotal,
					tax: tax,
					shipping: shippingCost,
					total: total
				};

				if (totalEl) {
					totalEl.dataset.amount = total.toFixed(2);
				}
			}

			// No shipping selection UI; nothing to apply/listen for

			paymentOptions.forEach(function(option) {
				option.addEventListener('click', function() {
					var selectedMethod = option.getAttribute('data-method');

					paymentOptions.forEach(function(otherOption) {
						var radio = otherOption.querySelector('input[type="radio"]');
						if (otherOption === option) {
							otherOption.classList.add('active');
							if (radio) {
								radio.checked = true;
							}
						} else {
							otherOption.classList.remove('active');
							if (radio) {
								radio.checked = false;
							}
						}
					});

					paymentPanels.forEach(function(panel) {
						if (panel.getAttribute('data-method') === selectedMethod) {
							panel.classList.remove('d-none');
						} else {
							panel.classList.add('d-none');
						}
					});
				});
			});

			// Initialize payment page
			async function initializePayment() {
				await loadCartItems();
				loadTaxRate();
				if (!ensureCartNotEmpty()) {
					return;
				}

				renderOrderItems();
				updateTotals();
			}

			// Call initialization
			initializePayment().then(() => { setBillingVisibility(); copyShippingToBilling(); });

			if (placeOrderBtn) {
				placeOrderBtn.addEventListener('click', async function() {
					// Require all necessary shipping fields before proceeding
					if (checkoutForm) {
						// Trigger native browser validation UI
						if (!checkoutForm.checkValidity()) {
							checkoutForm.reportValidity();
							return;
						}
					}

					if (!ensureCartNotEmpty()) return;

					// Collect shipping details
					const shipping = {
						firstName: document.getElementById('firstName').value.trim(),
						lastName: document.getElementById('lastName').value.trim(),
						email: document.getElementById('email').value.trim(),
						phone: document.getElementById('phone').value.trim(),
						country: document.getElementById('country').value,
						street: document.getElementById('street').value.trim(),
						barangay: document.getElementById('barangay').value.trim(),
						apartment: document.getElementById('apartment').value.trim(),
						city: document.getElementById('city').value.trim(),
						province: document.getElementById('province').value.trim(),
						postal: document.getElementById('postal').value.trim(),
						notes: document.getElementById('orderNotes').value.trim()
					};

					// Billing data
					const billingSame = document.getElementById('billingSameAsShipping')?.checked ?? true;
					const billing = billingSame ? {
						street: shipping.street,
						barangay: shipping.barangay,
						apartment: shipping.apartment,
						city: shipping.city,
						province: shipping.province,
						postal: shipping.postal
					} : {
						street: document.getElementById('bill_street').value.trim(),
						barangay: document.getElementById('bill_barangay').value.trim(),
						apartment: document.getElementById('bill_apartment').value.trim(),
						city: document.getElementById('bill_city').value.trim(),
						province: document.getElementById('bill_province').value.trim(),
						postal: document.getElementById('bill_postal').value.trim()
					};

					// Get selected methods
					const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'card';
					const shippingMethod = DEFAULT_SHIPPING_METHOD;

					// Build payload
					const payload = {
						action: 'create',
						payment_method: paymentMethod,
						shipping_method: shippingMethod,
						shipping: shipping,
						billing: billing,
						items: cartItems,
						totals: currentTotals
					};

					// Disable button while processing
					placeOrderBtn.disabled = true;
					placeOrderBtn.classList.add('disabled');
					placeOrderBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Placing Order...';

					try {
						const res = await fetch('ajax/orders.php?action=create', {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify(payload)
						});
						const data = await res.json();
						if (data.success) {
							// Clear any cached checkout totals
							sessionStorage.removeItem('checkoutTotals');
							localStorage.removeItem('checkoutTotals');
							// Redirect to orders page with success anchor
							window.location.href = 'orders.php?placed=1&id=' + encodeURIComponent(data.order_id);
						} else {
							alert('Failed to place order: ' + (data.error || 'Unknown error'));
						}
					} catch (err) {
						console.error(err);
						alert('An unexpected error occurred while placing the order.');
					} finally {
						placeOrderBtn.disabled = false;
						placeOrderBtn.classList.remove('disabled');
						placeOrderBtn.innerHTML = '<span class="d-flex align-items-center justify-content-center"><i class="bi bi-lock-fill me-2"></i>Place Secure Order</span>';
					}
				});
			}
		});
	</script>
</body>
</html>
