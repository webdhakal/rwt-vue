<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Credit Limit Exceeded</title>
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

        .wrap {
            width: 700px;
            margin: 0 auto;
            padding: 24px;
        }

        .bold {
            font-weight: bold;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .small {
            font-size: 12px;
            color: #333;
        }

        .box {
            border: 1px solid #000;
        }

        .pad {
            padding: 12px;
        }

        .mt-10 {
            margin-top: 10px;
        }

        .mt-20 {
            margin-top: 20px;
        }

        .title {
            font-size: 20px;
            font-weight: bold;
            color: #FF0000;
        }

        .line {
            border-top: 1px solid #000;
        }

        .items th,
        .items td {
            border: 1px solid #000;
            padding: 6px;
        }
    </style>
</head>

<body>

    <div class="wrap">

        <!-- Header -->
        <table>
            <tr>
                <td valign="top">
                    <div class="bold">MediSafe Supply</div>
                    <div>Unit 17/32-36 Dunheved Circuit</div>
                    <div>St Marys NSW 2760 - Australia</div>
                    <div>Phone: 02 8608 8548</div>
                </td>
                <td valign="top" class="right">
                    <div class="bold">Date:</div>
                    <div>[Date]</div>
                </td>
            </tr>
        </table>

        <div class="mt-20 title">Credit Account Limit Exceeded</div>

        <!-- Main Message -->
        <table class="box mt-10">
            <tr>
                <td class="pad">
                    <div>Dear <span class="bold">Company Admin</span>,</div>

                    <div class="mt-10">
                        This is to inform you that your company has <span class="bold">exceeded the approved credit
                            limit</span> on your credit account due to the following order.
                    </div>

                    <!-- Credit Summary -->
                    <table class="mt-20">
                        <tr>
                            <td class="bold">Company Name:</td>
                            <td class="right">[Company Name]</td>
                        </tr>
                        <tr>
                            <td class="bold">Credit Limit:</td>
                            <td class="right">$[Credit Limit]</td>
                        </tr>
                        <tr>
                            <td class="bold">Outstanding Amount:</td>
                            <td class="right">$[Outstanding Amount]</td>
                        </tr>
                        <tr>
                            <td class="bold">Over Limit By:</td>
                            <td class="right">$[Over Limit Amount]</td>
                        </tr>
                    </table>

                    <!-- Order Details -->
                    <div class="mt-20 bold">Order Details</div>

                    <table class="items mt-10">
                        <tr>
                            <th align="left">Order No</th>
                            <th align="left">Order Date</th>
                            <th class="right">Order Amount</th>
                        </tr>
                        <tr>
                            <td>{{ $order->order_ }}</td>
                            <td>[Order Date]</td>
                            <td class="right">$[Order Amount]</td>
                        </tr>
                    </table>

                    <!-- Product Details -->
                    <div class="mt-20 bold">Products</div>

                    <table class="items mt-10">
                        <tr>
                            <th align="left">Product Name</th>
                            <th class="center" width="80">Qty</th>
                            <th class="right" width="120">Total</th>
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


                    <div class="mt-20">
                        Regards,<br>
                        <span class="bold">MediSafe Supply Team</span>
                    </div>

                </td>
            </tr>
        </table>




    </div>

</body>

</html>
