<?php
use Magento\Framework\App\Bootstrap;

// تفعيل ظهور الأخطاء في حال وجود مشكلة أخرى
ini_set('display_errors', 1);
error_reporting(E_ALL);

// التصحيح هنا: النقطتان .. تعني الرجوع للخلف خطوة واحدة من pub
require __DIR__ . '/../app/bootstrap.php';

$bootstrap = Bootstrap::create(BP, $_SERVER);
$obj = $bootstrap->getObjectManager();

$state = $obj->get('Magento\Framework\App\State');
$state->setAreaCode('adminhtml');

// جلب آخر طلب
$orderCollection = $obj->create('\Magento\Sales\Model\ResourceModel\Order\Collection');
$orderCollection->setOrder('entity_id', 'DESC')->setPageSize(1);
$lastOrder = $orderCollection->getFirstItem();

echo "<style>body{font-family:sans-serif; padding:20px; line-height:1.6}</style>";
echo "<h1>🕵️‍♂️ Refund Button Diagnostic</h1>";

if (!$lastOrder->getId()) {
    die("<h3 style='color:red'>No orders found in the system!</h3>");
}

$payment = $lastOrder->getPayment();
$method = $payment->getMethodInstance();

echo "<h3>1. Order Details:</h3>";
echo "<b>Order ID:</b> " . $lastOrder->getIncrementId() . "<br>";
echo "<b>Payment Method:</b> " . $payment->getMethod() . "<br>";
// هنا الفحص الحاسم: هل الترانزكشن موجود؟
$transId = $payment->getLastTransId();
echo "<b>Last Transaction ID:</b> " . ($transId ? $transId : '<span style="color:red; font-weight:bold; background:yellow">EMPTY (Missing)</span>') . "<br>";

echo "<hr>";

// 1. فحص ملف الإعدادات XML
echo "<h3>2. Configuration (XML) Check:</h3>";
$scopeConfig = $obj->get('Magento\Framework\App\Config\ScopeConfigInterface');
$xmlSetting = $scopeConfig->getValue('payment/qicard_gateway/can_refund', \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
echo "<b>can_refund in config.xml:</b> " . ($xmlSetting ? '<span style="color:green">✅ Enabled (1)</span>' : '<span style="color:red; font-weight:bold">❌ Disabled or Missing (0)</span>') . "<br>";

// 2. فحص كلاس البرمجة PHP
echo "<h3>3. Code (PHP Class) Check:</h3>";
echo "<b>\$method->canRefund():</b> " . ($method->canRefund() ? '<span style="color:green">✅ True</span>' : '<span style="color:red">❌ False</span>') . "<br>";

echo "<hr>";

// النتيجة النهائية
echo "<h3>🚀 Conclusion:</h3>";
if ($method->canRefund() && $transId && $xmlSetting) {
    echo "<h2 style='color:green'>✅ SUCCESS: The Refund button SHOULD be visible!</h2>";
    echo "If you still don't see it, create a NEW order now.";
} else {
    echo "<h2 style='color:red'>❌ PROBLEM FOUND:</h2>";
    if (!$xmlSetting) echo "🔴 <b>Config XML</b> is missing 'can_refund=1'. Run 'setup:upgrade'.<br>";
    if (!$method->canRefund()) echo "🔴 <b>PHP Class</b> says refund is not allowed.<br>";
    if (!$transId) echo "🔴 <b>Transaction ID</b> is missing. The payment success code didn't save the Transaction ID.<br>";
}
?>