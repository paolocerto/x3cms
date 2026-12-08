<!DOCTYPE html PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html lang="<?php echo $lang ?>">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="format-detection" content="telephone=no">

  <title><?php echo $site->title ?></title>
  <style>
<?php
echo file_get_contents($_SERVER['DOCUMENT_ROOT'].'/themes/default/css/order.css');
?>
  </style>

</head>
<body style="margin:0; padding:0;" bgcolor="#F0F0F0" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">

<table border="0" width="100%" height="100%" cellpadding="0" cellspacing="0" bgcolor="#F0F0F0">
    <tr>
        <td align="center" valign="top" bgcolor="#F0F0F0" style="background-color: #F0F0F0;">

            <br>

            <table border="0" width="600" cellpadding="0" cellspacing="0" class="container">
                <tr>
                    <td class="container-padding header" align="left">
                        <a href="<?php echo $site->domain ?>" title="<?php echo $site->title ?>">
                            <?php echo $site->title ?>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td class="container-padding content" align="left">

                        <br>

                        <div class="title"><?php echo $subject ?></div>
                        <br>

<?php
if (isset($sub_subject) && !empty($sub_subject))
{
    echo '<div class="body-text">
            '.$sub_subject.'
            <br><br>
        </div>';
}
?>

                        <div class="hr">&nbsp;</div>
                        <br>

                        <!--[if mso]>
                        <table border="0" cellpadding="0" cellspacing="0" width="100%">
                            <tr>
                                <td width="50%" valign="top"><![endif]-->

                                    <table width="264" border="0" cellpadding="0" cellspacing="0" align="left" class="force-row">
                                        <tr>
                                            <td class="col" valign="top">
                                                &nbsp;&nbsp;
                                                <br><br>
                                            </td>
                                        </tr>
                                    </table>

                                    <table width="264" border="0" cellpadding="0" cellspacing="0" align="right" class="force-row">
                                        <tr>
                                            <td class="col" valign="top">
                                                <?php echo $client ?>
                                            <br><br>
                                            </td>
                                        </tr>
                                    </table>

                                    <?php echo $account ?>

                                <!--[if mso]>
                                </td>
                            </tr>
                       </table><![endif]-->

                        <div class="hr" style="clear: both;">&nbsp;</div>
                        <br>

                        <div class="subtitle">
                          <?php echo _X3CART_ORDER_CART ?>
                        </div>

                        <div class="body-text">
                            <?php echo $cart ?>
                            <br>
                        </div>

<?php
if (isset($ship) && !empty($ship))
{
?>
                        <div class="hr">&nbsp;</div>
                        <br>
                        <div class="subtitle">
                          <?php echo _X3CART_ORDER_SHIP.': '.$ship ?>
                        </div>
                        <br>
                        <div class="body-text">
                            <br>
                            <?php echo $ship_address ?>
                            <br><br>
                        </div>
                        <br>
<?php
    if (isset($note) && !empty($note))
    {
?>
                        <div class="body-text">
                            <?php echo $note ?>
                            <br><br>
                        </div>
<?php
    }
}

if (isset($fiscal) && !empty($fiscal))
{
?>

                        <div class="hr">&nbsp;</div>
                        <br>
                        <!--[if mso]>
                        <table border="0" cellpadding="0" cellspacing="0" width="100%">
                            <tr>
                                <td width="50%" valign="top"><![endif]-->

                                    <table width="264" border="0" cellpadding="0" cellspacing="0" align="left" class="force-row">
                                        <tr>
                                            <td>
                                                <div class="subtitle">
                                                    <?php echo _X3CART_ORDER_FISCAL ?>
                                                </div>
                                                <br>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="col" valign="top">
                                                <?php echo $fiscal ?>
                                                <br><br>
                                            </td>
                                        </tr>
                                    </table>

                                <!--[if mso]></td>
                                <td width="50%" valign="top"><![endif]-->

                                    <table width="264" border="0" cellpadding="0" cellspacing="0" align="right" class="force-row">
                                        <tr>
                                            <td>
                                                <div class="subtitle">
                                                    <?php echo _X3CART_ORDER_FISCAL_ADDRESS ?>
                                                </div>
                                                <br>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="col" valign="top">
                                                <?php echo $fiscal_address ?>
                                                <br><br>
                                            </td>
                                        </tr>
                                    </table>

                                <!--[if mso]></td>
                            </tr>
                        </table><![endif]-->
<?php
}

if (isset($howpay))
{
?>
                        <div class="hr" style="clear: both;">&nbsp;</div>
                        <br>
                        <div class="subtitle">
                          <?php echo _X3CART_ORDER_HOWPAY.': '.$howpay ?>
                        </div>
                        <br>
                        <div class="body-text">
                            <?php echo nl2br(stripslashes($howpay_details)) ?>
                            <br><br>
                        </div>
                        <br>

<?php
}

if (isset($info) && !empty($info))
{
?>
                        <div class="hr">&nbsp;</div>
                        <br>
                        <br>
                        <?php echo $info ?>
                        <br>
<?php
}
?>
                    </td>
                </tr>
                <tr>
                    <td class="container-padding footer-text" align="left">
                        <br><br>
                        <a href="mailto:<?php echo $site->replyto ?>"><?php echo $site->replyto ?></a><br>
                        <a href="https://<?php echo $site->domain ?>"><?php echo $site->domain ?></a><br>
                        <br><br>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>