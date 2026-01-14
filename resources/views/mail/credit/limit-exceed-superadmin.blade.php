<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Credit Limit Exceeded - Superadmin Alert</title>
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

        .title {
            font-size: 20px;
            font-weight: bold;
        }

        .mt-10 {
            margin-top: 10px;
        }

        .mt-20 {
            margin-top: 20px;
        }

        .box {
            border: 1px solid #000;
        }

        .pad {
            padding: 12px;
        }

        .line {
            border-top: 1px solid #000;
        }

        .items th,
        .items td {
            border: 1px solid #000;
            padding: 6px;
            vertical-align: top;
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

        <div class="mt-20 title">Superadmin Alert: Credit Limit Exceeded</div>

        <!-- Body -->
        <table class="box mt-10">
            <tr>
                <td class="pad">

                    <div>Dear <span class="bold">MediSafe Superadmin</span>,</div>

                    <div class="mt-10">
                        The following company has placed an order that has caused them to <span class="bold">exceed
                            their credit limit</span>.
                        Please review the details below.
                    </div>

                    <!-- Company + Credit Summary -->
                    <div class="mt-20 bold">Company &amp; Credit Summary</div>
                    <table class="mt-10">
                        <tr>
                            <td class="bold">Company Name:</td>
                            <td class="right">[Company Name]</td>
                        </tr>


                        <tr>
                            <td class="bold">Credit Limit:</td>
                            <td class="right">$[Credit Limit]</td>
                        </tr>
                        <tr>
                            <td class="bold">Outstanding Amount (Before Order):</td>
                            <td class="right">$[Outstanding Before]</td>
                        </tr>
                        <tr>
                            <td class="bold">Order Amount:</td>
                            <td class="right">$[Order Amount]</td>
                        </tr>
                        <tr>
                            <td class="bold">New Outstanding (After Order):</td>
                            <td class="right">$[Outstanding After]</td>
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
                            <th align="left">Order Status</th>
                            <th class="right">Order Total</th>
                        </tr>
                        <tr>
                            <td>[Order Number]</td>
                            <td>[Order Date]</td>
                            <td>[Order Status]</td>
                            <td class="right">$[Order Amount]</td>
                        </tr>
                    </table>

                    <!-- Products -->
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
                        Action required: Please decide whether to <span class="bold">hold</span> the order, <span
                            class="bold">approve</span> an exception,
                        or request the company to settle the outstanding balance.
                    </div>

                    <div class="mt-20">
                        Regards,<br>
                        <span class="bold">MediSafe System</span>
                    </div>

                </td>
            </tr>
        </table>



    </div>

</body>

</html>
