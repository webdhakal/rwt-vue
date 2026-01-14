<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Tax Invoice</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: Arial, sans-serif;
      font-size: 14px;
      color: #000;
    }
    table {
      border-collapse: collapse;
      width: 100%;
    }
    .page {
      width: 700px;
      margin: 0 auto;
      padding: 24px;
    }
    .bold { font-weight: bold; }
    .right { text-align: right; }
    .center { text-align: center; }
    .mt-10 { margin-top: 10px; }
    .mt-20 { margin-top: 20px; }
    .mt-30 { margin-top: 30px; }
    .title {
      font-size: 28px;
      font-weight: bold;
      text-align: center;
      padding: 20px 0;
    }
    .line { border-top: 1px solid #000; }
    .items th, .items td {
      border: 1px solid #000;
      padding: 6px;
    }
    .totals td { padding: 4px 0; }
    .small { font-size: 12px; color: #333; }
  </style>
</head>
<body>

<div class="page">

  <!-- Header -->
  <table>
    <tr>
      <td width="55%" valign="top">
        <div class="bold">Invoice to:</div>
        <div class="bold">Mr John Citizen</div>
        <div>1 Central Street</div>
        <div>Sydney NSW 2000</div>
      </td>

      <td width="45%" valign="top" class="right">
        <div class="bold">MediSafe Supply</div>
        <div>Unit 17/32-36 Dunheved Circuit</div>
        <div>St Marys NSW 2760 - Australia</div>
        <div>Phone: 02 8608 8548</div>

        <table class="mt-10">
          <tr>
            <td class="right bold">Date:</td>
            <td class="right">15/06/2016</td>
          </tr>
          <tr>
            <td class="right bold">Invoice No:</td>
            <td class="right">ABC003</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <div class="title">Tax Invoice</div>

  <!-- Items -->
  <table class="items mt-20">
    <tr>
      <th align="left">Product / Service</th>
      <th class="center" width="80">Qty</th>
      <th class="right" width="150">Total</th>
    </tr>
    <tr>
      <td>BLUE POWDER FREE EXAMINATION GLOVES</td>
      <td class="center">1</td>
      <td class="right">$200.00</td>
    </tr>
    <tr>
      <td>Cleantouch Powder Free Vinyl Examination Gloves</td>
      <td class="center">2</td>
      <td class="right">$300.00</td>
    </tr>
  </table>

  <!-- Totals -->
  <table class="mt-20">
    <tr>
      <td width="55%"></td>
      <td width="45%">
        <table>
          <tr>
            <td class="bold">Amount</td>
            <td class="right">$500.00</td>
          </tr>
          <tr>
            <td class="bold">GST (10%)</td>
            <td class="right">$50.00</td>
          </tr>
          <tr>
            <td colspan="2" class="line"></td>
          </tr>
          <tr>
            <td class="bold">Total Paid Amount</td>
            <td class="right bold">$550.00</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <!-- Footer Message -->
  <div class="mt-30 center small">
    This is a system generated invoice.
  </div>

</div>

</body>
</html>
