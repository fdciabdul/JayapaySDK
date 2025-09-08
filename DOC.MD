# 1\. JayaPay API Reference

This document is intended for technical developers with Java development skills. For  
Java code examples, please refer to the Java code examples on the right .  
We welcome your inquiries by contacting us on Telegram Messenger 👨‍💻 [Caesar](https://t.me/huaqiang_666) .  
  
 

# II. Description

## Unified request method

HTTP POST

## ContentType

application/json

## Signature

### The dark area on the right is the signature tool category

```plaintext
import com.google.gson.JsonObject;
import org.apache.commons.codec.binary.Base64;
import org.apache.http.HttpResponse;
import org.apache.http.HttpStatus;
import org.apache.http.client.HttpClient;
import org.apache.http.client.methods.HttpPost;
import org.apache.http.entity.StringEntity;
import org.apache.http.impl.client.DefaultHttpClient;
import org.apache.http.util.EntityUtils;
import org.apache.tomcat.util.http.fileupload.IOUtils;
import javax.crypto.Cipher;
import java.io.ByteArrayOutputStream;
import java.io.IOException;
import java.security.KeyFactory;
import java.security.NoSuchAlgorithmException;
import java.security.interfaces.RSAPrivateKey;
import java.security.interfaces.RSAPublicKey;
import java.security.spec.InvalidKeySpecException;
import java.security.spec.PKCS8EncodedKeySpec;
import java.security.spec.X509EncodedKeySpec;
import java.util.ArrayList;
import java.util.Collections;
import java.util.List;
/**
 * <p>
 *  JayaPay RSA签名工具类
 * </p>
 *
 * @author JayaPay
 */
public class JayaPayRequestUtil {
  /**
   * 验证签名
   * @param params
   * @return
   */
  public static boolean verifySign(JsonObject params, String publickey) throws InvalidKeySpecException, NoSuchAlgorithmException {
    String platSign = params.remove("platSign").getAsString(); // 签名
    List<String> paramNameList = new ArrayList<>(params.keySet());
    Collections.sort(paramNameList);
    StringBuilder stringBuilder = new StringBuilder();
    for (String name : paramNameList) {
      stringBuilder.append(params.get(name).getAsString());
    }
    System.out.println("keys:" + stringBuilder);
    String decryptSign  = publicDecrypt(platSign, getPublicKey(publickey));
    System.out.println("decryptSign:" + decryptSign);
    return stringBuilder.toString().equals(decryptSign);
  }
  /**
   * 私钥加密
   * @param data
   * @param privateKey
   * @return
   */
  public static String privateEncrypt(String data, RSAPrivateKey privateKey){
    try{
      Cipher cipher = Cipher.getInstance("RSA");
      cipher.init(Cipher.ENCRYPT_MODE, privateKey);
      return Base64.encodeBase64String(rsaSplitCodec(cipher, Cipher.ENCRYPT_MODE, data.getBytes("UTF-8"), privateKey.getModulus().bitLength()));
    }catch(Exception e){
      throw new RuntimeException("加密字符串[" + data + "]时遇到异常", e);
    }
  }
  /**
   * 公钥解密
   * @param data
   * @param publicKey
   * @return
   */
  public static String publicDecrypt(String data, RSAPublicKey publicKey){
    try{
      Cipher cipher = Cipher.getInstance("RSA");
      cipher.init(Cipher.DECRYPT_MODE, publicKey);
      return new String(rsaSplitCodec(cipher, Cipher.DECRYPT_MODE, Base64.decodeBase64(data), publicKey.getModulus().bitLength()), "UTF-8");
    }catch(Exception e){
      throw new RuntimeException("解密字符串[" + data + "]时遇到异常", e);
    }
  }
  /**
   * 得到私钥
   * @param privateKey 密钥字符串（经过base64编码）
   */
  public static RSAPrivateKey getPrivateKey(String privateKey) throws NoSuchAlgorithmException, InvalidKeySpecException {
    //通过PKCS#8编码的Key指令获得私钥对象
    KeyFactory keyFactory = KeyFactory.getInstance("RSA");
    PKCS8EncodedKeySpec pkcs8KeySpec = new PKCS8EncodedKeySpec(Base64.decodeBase64(privateKey));
    RSAPrivateKey key = (RSAPrivateKey) keyFactory.generatePrivate(pkcs8KeySpec);
    return key;
  }
  /**
   * 得到公钥
   * @param publicKey 密钥字符串（经过base64编码）
   */
  public static RSAPublicKey getPublicKey(String publicKey) throws NoSuchAlgorithmException, InvalidKeySpecException {
    //通过X509编码的Key指令获得公钥对象
    KeyFactory keyFactory = KeyFactory.getInstance("RSA");
    X509EncodedKeySpec x509KeySpec = new X509EncodedKeySpec(Base64.decodeBase64(publicKey));
    RSAPublicKey key = (RSAPublicKey) keyFactory.generatePublic(x509KeySpec);
    return key;
  }
  private static byte[] rsaSplitCodec(Cipher cipher, int opmode, byte[] datas, int keySize){
    int maxBlock = 0;
    if(opmode == Cipher.DECRYPT_MODE){
      maxBlock = keySize / 8;
    }else{
      maxBlock = keySize / 8 - 11;
    }
    ByteArrayOutputStream out = new ByteArrayOutputStream();
    int offSet = 0;
    byte[] buff;
    int i = 0;
    try{
      while(datas.length > offSet){
        if(datas.length-offSet > maxBlock){
          buff = cipher.doFinal(datas, offSet, maxBlock);
        }else{
          buff = cipher.doFinal(datas, offSet, datas.length-offSet);
        }
        out.write(buff, 0, buff.length);
        i++;
        offSet = i * maxBlock;
      }
    }catch(Exception e){
      throw new RuntimeException("加解密阀值为["+maxBlock+"]的数据时发生异常", e);
    }
    byte[] resultDatas = out.toByteArray();
    IOUtils.closeQuietly(out);
    return resultDatas;
  }
  public static String doPost(String url,String json) throws IOException {
    HttpClient client = new DefaultHttpClient();
    HttpPost post = new HttpPost(url);
    StringEntity s = new StringEntity(json);
    s.setContentEncoding("UTF-8");
    s.setContentType("application/json");//发送json数据需要设置contentType
    post.setEntity(s);
    HttpResponse res = client.execute(post);
    if(res.getStatusLine().getStatusCode() == HttpStatus.SC_OK){
      return EntityUtils.toString(res.getEntity());// 返回json格式：
    }
    return null;
  }
}
```

### Unified signature generation rules:

RSA-based signature verification method.  
All non-null parameter keys are sorted in ASCII order, and the parameter values ​​(excluding the key) are concatenated.  
The RSA algorithm is then used to calculate the string and generate the signature string.  
 

### Parameter example values

| parameter | type |
| --- | --- |
| merchantCode | S820211021094748000001 |
| method | BCA |
| orderNum | T1642592278863 |
| payMoney | 150.60 |
| productDetail | Test Pay |
| notifyUrl | your notify ur |
| dateTime | 2022-01-01 10:55:00 |
| name | JackMa |
| expiryPeriod | 1440 |
| email | test@email.com |
| phone | 082122965511 |

### Concatenating Strings

Example  
First, sort the string by ASCII according to the parameter Key, then encrypt it.  
StrA = 2022-01-01 10:55: 00test@email.com1440S820211021094748000001014JackMayour notify  
urlT1642593166888150.60082122965511Test Pay

### Calculate the signature

Use the key pair you configured in the JayaPay merchant backend and your private key to perform RSA encryption (StrA) to obtain the final signature string  
sign = IMLn23c4orM+7pZhHoRmbjrol4X33jeAqFxbZuQ+pnznBIGhb6Ail3qQPmKwcuhNCt536nmldpbWI72  
k1lDxd0zZ95ZHElcNzwTFHFKtd8063uy6rFaxaW6DQ47t4U/95dpGfHAZe0GiIFAQ6xQquaoLINyQa4QqL+cpB  
JFEg1dyW6GYLFSdJnx7ycQvFYllmOpGZmdPLny62GvrCWvkiIARUsmc9fpkpTx5UQEDTgmhwdCKBkhHVsx2AiQ  
bYDxZ5WBuU1GZeiJjPuzSxvzWP6VoQBsfpwTI5kdJs6aQCekGO2/YScD+tGgrm2J89Pc/axPcb1xZzsi5SxpWh  
feabQ\\u003d\\u003d

# 3\. Configure merchant public key information

## 1\. Bind Google verification code

Log in `**商户后台-个人中心-安全信息**`and use Google Authenticator to scan the QR code on the page to bind your account

## 2.RSA key pair generation address

`POST http://pay.hehebo.com:15082/index-rsa.jsp`

## 3\. Configure the public key

Click `**收付款配置-API配置**`, fill in your public key information and save. Configuration is complete

## 4\. Merchant backend address

`https://merchant.jayapayment.com/`  
 

# 4\. Fiat currency collection order

Orders placed on behalf of the customer support fiat and digital currencies (USDT/BTC/ETH/TRX). If you wish to trade in digital currency, please set orderType=1 and enter the corresponding currency and network.  
When trading in digital currency, the currency and network are required. You will need to specify which digital currency you wish to trade with.  
Currently, only USDT is supported.  
You will also need to specify which network (TRC20/BEP20/OMNI/ERC20/TRX) you wish to trade with.  
Currently, TRC20 is supported.  
We will be adding trading for other currencies and networks in the future. Stay tuned.  
 

## 1\. Code Examples

### The code example is for reference only. For detailed parameter description, please refer to`**请求参数说明**`

```plaintext

import com.google.gson.Gson;
import com.google.gson.JsonObject;
import java.io.IOException;
import java.security.NoSuchAlgorithmException;
import java.security.spec.InvalidKeySpecException;
import java.util.Map;
import java.util.TreeMap;
public class JayaPayDemo {
  // 测试账号
  private static final String MCH_ID = "S820211021094748000001";  // 商户号
  private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
  private static final String MCH_PRIVATE_KEY = "MIICeAIBADANBgkqhkiG9w0BAQEFAASCAmIwggJeAgEAAoGBAJU8gKFKD0luIYx7X8+JRdCIE0UDBctS6LjXxWLEv/EO7jDBTid6zYP1KmNgpd2DAWWtBFBSQ+gcNwVZZSBHJiSDqVvvJVs2FEbeBvfdv4X93+IYRAXksBasSW5Tpdshbo82pVL4V7wuKCuFLk9UxBHbpQjWAbfyF66RmwIbZD71AgMBAAECgYBjPe7UU2nDDSfmQg0++CyjNjqKRC5QPfxhH6w1uF1kMueXKJWOj42n2RutJpJmsj31nY8m0u4xpsG4HvCu/GGSFhhKZCHLvzp41oY2ubYj9nuFNU//81LycQjulWo2y0UUBY0k2piEt+SwPaiUNbT6nMxNMjlnjRe2okp/3rw+KQJBANG3YlZWoVbCEqzy64bJJLxiPsCA5ErGB0NzRGitq44xkhqGtR8ZZQyVz40pruNa58d73O2xyJSy5+fmZGn4E+sCQQC2LBnguj0CSCKub0mPDcunTTz9V79VXBBZdlB1/YGmRUx2s4sQrJNZS7rL4EqBQ3maIRnG+s+AXCSTfsYrV6CfAkEAxugnVfpelhoGepEAgNuggyivmgfl/2Gpm/jk5l/qOjib+ZrQiQmeBPzGWX4yiSM8eMDrP2sC8r5pJFMp5DRONwJBAJ4n4XuSFJ9jgwCPy3vvzSv9SYLk6E6yM9uHdUlKgoGYzk6Lh6M9QFuY/J49plFdBDiEnj16yCU3WeXXfTJpzB8CQQDMNMR/rIOTE9xGybS3mlQbt22AUnO6XhupWcckEKW4nPGxATwYBQzCY3i/9FTGN0vA+9ZPC2cwHtNxI2kXf3Vp";  // 商户私钥
  private static final String payUrl = "https://openapi.jayapayment.com/gateway/prepaidOrder";
  private static final String cashUrl = "https://openapi.jayapayment.com/gateway/cash";
  private static final String payNotify = "your notify url";
  private static final String cashNotify = "your notify url";
  public static void main(String[] args) throws Exception {
    // 代收
    pay();
  }
  private static void pay() throws Exception {
    Map<String, String> requestParams = new TreeMap<>();
    requestParams.put("merchantCode", MCH_ID);
    requestParams.put("orderType", "0"); // 订单类型（0-法币交易）
    requestParams.put("method", "BCA"); // 支付渠道
    requestParams.put("orderNum", "T1642592278863"); // 商户订单号
    requestParams.put("payMoney", "150");  // 订单金额
    requestParams.put("name", "JackMa");// 客户名称
    requestParams.put("phone", "082122965511"); // 手机号
    requestParams.put("email", "test@email.com");// 客户邮箱
    requestParams.put("notifyUrl", payNotify);// 回调地址
    requestParams.put("dateTime", "20220101235959");// 时间戳 格式 yyyyMMddHHmmss
    requestParams.put("expiryPeriod", "1440"); // 过期时间 单位(分)
    requestParams.put("productDetail", "Test Pay");// 订单详情
    StringBuilder stringBuilder = new StringBuilder();
    for (String key : requestParams.keySet()) {
      stringBuilder.append(requestParams.get(key));  // 拼接参数
    }
    String keyStr = stringBuilder.toString();  // 得到待加密的字符串
    System.out.println("keyStr:" + keyStr);
    String signedStr = JayaPayRequestUtil.privateEncrypt(keyStr, JayaPayRequestUtil.getPrivateKey(MCH_PRIVATE_KEY));  // 私钥加密
    requestParams.put("sign", signedStr);
    String postJson = new Gson().toJson(requestParams);
    System.out.println("Post Json Params:" + postJson);
    String responseJson = JayaPayRequestUtil.doPost(payUrl, postJson);  // 发送 post json请求
    System.out.println("Response Msg:" + responseJson);
  }
}
```

```plaintext

<?php
    // 平台公钥，从密钥配置中获取
    // platform public key, from Secret key config
    $platPublicKey = 'MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiaKBgQCcEUIvQ/5L+SWbHOeR8VFeZvLbUk7V7OeEAQlQwIVLSZMTef3KtsOKKAsUYPf/aAcKRzZZXECODsPQiDPcdZvM/rFkgrFWkR7lPjTj5SiPxGaiK2Z2sne7A8aDF7fV/D7lfmEwNdZ7FWKVEB84/81BHnlGUwb5HpRTISG+boSO6wIDAQAB';
    // 商户私钥，商户自己生成
    // mchchant private key
    $mchPrivateKey = 'MIICdwIBADANBgkqhkiG9w0BAQEFAASCAmEwggJdAgEAAoGBAMigm7rtWnTeNagwFzGTH+Uw1ypbiy7VhIoFJbgSYSSHdCaXWdT/l2+2fQlEYgAETVZ/IXB29MCnrf3O0dwRFXiipIbsm5zyqSLiS6cKXe8zN1/PlQWUbEt5wyWm0GADB/4bV6eu6gA7sGXmjQqrzfKZkcie3aK7+7ry1NFxTI51AgMBAAECgYEAklqXQAVlt1tiSQ7L3J425jp6u6uMHN4lkYmvuleuBbfKQ1yla3wIPLYjAF+iHeEFidOz0Rb19JRdmIkHDkJoJg2W27LvO6RdUwzgRnsuA3OuNz97w08B3aXXbPmB91nTFjKSlUsbh3IQWP71noxW+iKn844EW5hC5Gvn4L3quAECQQDrz1r0VKIbBSBB2aLuz1XyD/TBT2aRhvOKf0XtTRiQhNjtJxoQmvNbbhvUwj8an7HyCuihAbdbrC2ymFFyOSDZAkEA2c4Yudi48C6COrroi1cWgPlEFeGJXP/V1k5loZ1n2vstYAGPhAB4wUnFBLDvMqaBzWJt7MRkiazT8KnBQCDY/QJAMXpNlEyZwt+deBOpO0BnwSWV7mWxmMFfImU4D+WITPbC7aexsWBBxaJh1o93XCe715RwYTAR//stj3akSDoyaQJAa4FKuxC51/Nc3Fg9R+modeiTLqmv/3NXvPvdNjRXesLX1rduex0wfVdII9ShfEKrdxDKaT9W0NyzD+r6NAkCkQJBAMAnTgPYf0f7rh417GdoP7R7Nwi8KBKwPHlmfRukibOQlKt9xjqpsKJwglLn8pcnXbYbswXIdqzuBvIGAe3OWNg=';
    // 商户ID，从商户信息中获取
    // merchent ID from idntask, from User info
    $merchantCode = 'YOUR MERCHANT ID';
    // 支付金额 pay money
    $payMoney = '20000';
    // Payment method of your choice refer: https://doc.jayapayment.com/#3-2 - method字段
    $method = 'BCA';
    //订单类型（0-法币交易）
    $orderType = '0';
    // 商户订单号
    // Merchant system unique order number
    $orderNum = 'T'.date("YmdHis",time());
    // 描述
    // The virtual account description
    $productDetail = 'Test Pay';
    $dateTime = date("YmdHis",time());
    // 邮箱
    // Customer's email address
    $email = 'test@test.com';
    // 手机号码
    // Customer's mobile number
    $phone = '082112345678';
    // 在付款确认页面显示的转账对象
    // Display name on bank confirmation display
    $name = 'Neo';
    // 回调地址
    // url for callback
    $notifyUrl = 'http://example.com/callback';
    // 订单过期时间 Order expiration time
    $expiryPeriod = '1000';
    $params = array(
        'merchantCode' => $merchantCode,
        'orderType' => $orderType,
        'method' => $method,
        'orderNum' => $orderNum,
        'payMoney' => $payMoney,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'notifyUrl' => $notifyUrl,
        'dateTime' => $dateTime,
        'expiryPeriod' => $expiryPeriod,
        'productDetail' => $productDetail
    );
    ksort($params);
    $params_str = '';
    foreach ($params as $key => $val) {
        $params_str = $params_str . $val;
    }
    $sign = pivate_key_encrypt($params_str, $mchPrivateKey);
    $params['sign'] = $sign;
    $params_string = json_encode($params);
    $url = 'https://openapi.jayapayment.com/gateway/prepaidOrder';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params_string);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Content-Length: ' . strlen($params_string))
    );
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //execute post
    $request = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if($httpCode == 200)
    {
        $result = json_decode($request, true);
        echo "platRespCode :". $result['platRespCode'] . "\n";
        echo "platRespMessage :". $result['platRespMessage'] . "\n";
        echo "platOrderNum :". $result['platOrderNum'] . "\n";
        echo "orderNum :". $result['orderNum'] . "\n";
        echo "method :". $result['method'] . "\n";
        echo "name :". $result['name'] . "\n";
        echo "email :". $result['email'] . "\n";
        echo "vaNumber :". $result['vaNumber'] . "\n";
        echo "payMoney :". $result['payMoney'] . "\n";
        echo "payFee :". $result['payFee'] . "\n";
        echo "productDetail :". $result['productDetail'] . "\n";
        echo "platSign :". $result['platSign'] . "\n";
        $decryptStr = public_key_decrypt($result['platSign'], $platPublicKey);
        echo "decryptStr :". $decryptStr . "\n";
    }
    else {
        echo $httpCode;
    }
    function pivate_key_encrypt($data, $pivate_key)
    {
        $pivate_key = '-----BEGIN PRIVATE KEY-----'."\n".$pivate_key."\n".'-----END PRIVATE KEY-----';
        $pi_key = openssl_pkey_get_private($pivate_key);
        $crypto = '';
        foreach (str_split($data, 117) as $chunk) {
            openssl_private_encrypt($chunk, $encryptData, $pi_key);
            $crypto .= $encryptData;
        }
        return base64_encode($crypto);
    }
    function public_key_decrypt($data, $public_key)
    {
        $public_key = '-----BEGIN PUBLIC KEY-----'."\n".$public_key."\n".'-----END PUBLIC KEY-----';
        $data = base64_decode($data);
        $pu_key =  openssl_pkey_get_public($public_key);
        $crypto = '';
        foreach (str_split($data, 128) as $chunk) {
            openssl_public_decrypt($chunk, $decryptData, $pu_key);
            $crypto .= $decryptData;
        }
        return $crypto;
    }
```

## 2\. Request address

**The default docking mode is H5 cashier mode. If you need to dock with API cashier mode, you need to contact customer service to apply for whitelisting before docking.**

Cashier (Mode 1): `POST https://openapi.jayapayment.com/gateway/prepaidOrder`

API (mode 2): `POST https://openapi.jayapayment.com/gateway/pay`

Mode 2 QRIS will return two types of data: QR code URL and QR code original data. You can determine whether the payData starts with Http

### **Note: Do not enter Chinese characters in any of the parameters!!!**

## 3\. Request Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| merchantCode | string(32) | Y   | **Merchant ID,** `**商户平台-个人中心-个人信息**`**obtained in** | S820211021094748000001 |
| orderType | string(10) | Y   | Order Type | 0-Fiat currency transactions |
| method | string(16) | N   | **Payment method**  <br>**1\. If you need to specify a payment method, you can select one from the sample payment method list on the right;**  <br>**2\. If you do not want to specify a payment method, you do not need to pass this parameter (only for cashier mode), and you can select a payment method on our cashier page.** | BCA  <br>MANDIRI  <br>PERMATA  <br>CIMB  <br>BNI  <br>MAYBANK  <br>DANAMON  <br>BRI  <br>BSI  <br>BNC  <br>OVO  <br>DANA  <br>LINKAJA  <br>SHOPEEPAY  <br>QRIS  <br>GOPAY\_QRIS  <br>ALFAMART  <br>TRANSFER\_BCA |
| orderNum | string(64) | Y   | Merchant order number | 10000001 |
| payMoney | int(10) | Y   | **Payment amount (can only be an integer, no decimals)** | 150,000 |
| productDetail | string(100) | Y   | Payment Description | Test goods |
| notifyUrl | string(164) | Y   | Order payment success asynchronous notification address (used to receive notifications after the order transaction is successful) | https://host:port/notifyUrl |
| dateTime | string(32) | Y   | Timestamp format: yyyyMMddHHmmss | 20190101235959 |
| expiryPeriod | int(5) | Y   | Order expiration time (unit: minutes). If there is no special requirement, try to set the expiration time as long as possible. Too short a time will easily lead to expiration. | 1440 |
| name | string(64) | Y   | Customer Name | Jack |
| email | string(64) | Y   | User mailbox | Test@gmail.com |
| phone | string(32) | Y   | User's mobile phone number | 1234567890 |
| sign | string(255) | Y   | sign | fnbSOvY83pr8hXg+FdNNYi2ubQUGNv/qGYc4TjRl+XxO2jo92dyjKHFU9/4hNECilMooOcH |

## 4\. Request message example

```plaintext
{
    "merchantCode": "S820211021094748000001",
    "orderType": "0",
    "method": "BCA",
    "orderNum": "T1642593166888",
    "payMoney": "10000",
    "productDetail": "Test Pay",
    "notifyUrl": "your notify url",
    "dateTime": "2022-01-01 10:55:00",
    "expiryPeriod": "1440",
    "name": "JackMa",
    "email": "test@email.com",
    "phone": "082122965511",
    "sign": "fnbSOvY83pr8hXg+FdNNYi2ubQUGNv/qGYc4TjRl+Xxd1yc9fpkpTx5UQEDTgmhwdCKBkhHVsx2AiQbYDxZ5WBuU1GZeiJ"
}
```

## 5\. Response Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| platRespCode | String | Y   | Whether the service request is successful | FAIL: Failure\\SUCCESS: Success |
| platRespMessage | String | Y   | Interface response information prompt | Request Transaction Success |
| platOrderNum | String | Y   | Platform order number | PI1453242857400963072 |
| payMoney | string | Y   | Payment amount | 10000 |
| payFee | string | Y   | Fee Amount | 5.32 |
| method | String | Y   | Payment Methods | BCA |
| productDetail | String | Y   | Product Details | apple |
| name | String | Y   | Customer Name | Jack |
| email | String | Y   | Customer Email | Test@gmail.com |
| orderNum | String | Y   | Merchant order number | 23645782 |
| url | Object | N   | Cashier link | Request to place an order at the cashier (mode 1), returned when 'platRespCode' is SUCCESS |
| payData | Object | N   | Payment Information | Request for order collection (mode 2), returned when 'platRespCode' is SUCCESS |

## 6\. Successful response message example

## Example of a successful response message for placing an order at the cashier (mode 1)

```plaintext

{
  "platOrderNum": "BCA1483771634191044608",
  "payMoney": "10000",
  "payFee": "10",
  "method": "BCA",
  "productDetail": "Test Pay",
  "name": "JackMa",
  "orderNum": "T1642593166888",
  "platRespCode": "SUCCESS",
  "platRespMessage": "Request Transaction Success",
  "url": "https://openapi.jayapayment.com/gateway/order/BCA123456789",
  "email": "test@email.com"
}
```

## Example of a successful response message for order collection (mode 2)

```plaintext
{
  "platOrderNum": "BCA1483771634191044608",
  "payMoney": "150",
  "payFee": "16",
  "method": "BCA",
  "productDetail": "Test Pay",
  "name": "JackMa",
  "orderNum": "T1642593166888",
  "platRespCode": "SUCCESS",
  "platRespMessage": "Request Transaction Success",
  "payData": "874961198466",
  "email": "test@email.com"
}
```

## Example of a successful response message for order collection (mode 2) method="TRANSFER\_XXX"

### payData Parameter Description

| parameter | type | describe | Example |
| --- | --- | --- | --- |
| payeeBankCard | string | Payment card number | 12345689 |
| payeeBankUsername | string | Payee Name | Cardholder Name |
| payeeBankName | string | Receiving bank | BRI |
| matchRule | string | The payment matching method RANDOM\_AMOUNT is a random amount | RANDOM\_AMOUNT |
| matchingId | string | The payment matching value has different data according to different matching rules | 20099 |

### When the matchRule in payData is RANDOM\_AMOUNT, please use the matchingId in payData for the actual payment amount.

```plaintext
{
  "method": "TRANSFER_XXX",
  "productDetail": "test",
  "orderNum": "202310222760012",
  "platRespCode": "SUCCESS",
  "platOrderNum": "PT193B35EC8D404025",
  "payMoney": "20000",
  "payFee": "0",
  "name": "test",
  "platRespMessage": "Request Transaction Success",
  "payData": "{\"payeeBankCard\":\"123456789\",\"payeeBankUsername\":\"CardholderS Name\",\"matchingId\":\"20076\",\"payeeBankName\":\"BRI\",\"matchRule\":\"RANDOM_AMOUNT\"}",
  "email": "12345678@gmail.com"
}
```

## Failure response message example

```plaintext
{
    "platRespCode": "FAIL",
    "platRespMessage": "the orderNum already exists"
}
```

## 7\. Collect asynchronous notifications

### Please note: The current collection service will only receive a callback notification when the order payment is successful

### When verifying the signature, you must use `**商户后台-收付款配置-API配置**`the provided `**平台公钥**`decryption code! ! !

### After receiving asynchronous notification, you need to respond to `**SUCCESS**`the string

### Otherwise JayaPay will continue to send 5 notifications

```plaintext

import com.google.gson.JsonObject;
public class JayaPayNotify {
    // 测试账号
    private static final String MCH_ID = "S820211021094748000001";  // 商户号
    private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
    public static void main(String[] args) throws Exception {
        // 代收
        JsonObject notifyBody = new jsonObject();
        boolean verifyResult = JayaPayRequestUtil.verifySign(notifyBody,PLAT_PUBLIC_KEY);
        if (verifyResult) {
            // ... 签名验证通过,处理正常的业务逻辑
        } else {
            // ... 签名验证错误
        }
    }
}
```

```plaintext
<?php
$res = json_decode(file_get_contents('php://input'), true);
$platSign = $res['platSign'];
unset($res['platSign']);
$public_key = 'MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQDFJ/AmUV4Z8udG8aOBUt/kEwc/DbxF5Gtfw6Y00NHQ4Pz2X2x9IxjUZxn2dnFxmrmhqKNlfwXOqyejhBzi0pSHyGoI4XP9IEfZGO6YkSb9DCY1ZxX8fDl2G+tPCbWYTVO4JutFmzTWgk1Uhhu6L9dlOMUHvZf3/6czA/a9C7azXwIDAQAB';
$decryptSign = public_key_decrypt($platSign, $public_key);
$params = $res;
ksort($params);
$params_str = '';
foreach ($params as $key => $val) {
    $params_str = $params_str . $val;
}
if($params_str == $decryptSign) {
    if($res['code'] == '00') {
        echo 'success';
    }
    else {
        echo 'fail';
    }
}
else {
    echo 'fail';
}
function public_key_decrypt($data, $public_key)
{
    $public_key = '-----BEGIN PUBLIC KEY-----'."\n".$public_key."\n".'-----END PUBLIC KEY-----';
    $data = base64_decode($data);
    $pu_key =  openssl_pkey_get_public($public_key);
    $crypto = '';
    foreach (str_split($data, 128) as $chunk) {
        openssl_public_decrypt($chunk, $decryptData, $pu_key);
        $crypto .= $decryptData;
    }
    return $crypto;
}
```

| parameter | describe | Example |
| --- | --- | --- |
| code | Response Status | 00  |
| msg | Response information | SUCCESS |
| status | Payment results | INIT\_ORDER: Order initialization  <br>NO\_PAY: Not paid  <br>SUCCESS: Payment successful  <br>PAY\_CANCEL: Cancel  <br>PAY\_ERROR: Payment failed |
| platOrderNum | Platform order number | BK\_1563278763273 |
| orderNum | Merchant order number | T1231511321515 |
| method | Payment Methods | Requested method |
| name | Customer Name | Neo |
| payMoney | Collection amount | 100000 |
| payFee | Handling Fees | 500 |
| email | Mail | 123123@gmail.com |
| phone | Phone number | 123456798 |
| platSign | Platform Signature | ja6R8eukQY9jc8zrhtf34654ungj7u8sdgdfjfs |

## 8\. Asynchronous Notification Message Example

```plaintext
{
    "code": "00",
    "msg": "SUCCESS",
    "status": "SUCCESS",
    "platOrderNum": "BCA1483771634191044608",
    "orderNum": "T1642593166888",
    "method": "BCA",
    "name": "JackMa",
    "payMoney": "150",
    "payFee": "16",
    "email": "123324234@gmail.com",
    "phone": "123456789",
    "platSign": "ja6R8eukQY9jc8zrhtf34654ungj7u8sdgdfjfs"
}
```

# 5\. Digital Collection Order

The order collection service supports both fiat currency and digital currency (USDT/BTC/ETH/TRX) transactions. If you want to use digital currency transactions, please set orderType=1;

Use merchant user ID to distinguish transactions between different users

Our digital collection orders are divided into two modes: order mode and no order mode

For example: Cashier version (v1.0 and v3.0 are single mode versions; v2.0 and v4.0 are non-single mode versions)

Ex: v1.0, v2.0-only display payment address

Ex: v3.0, v4.0 - display QR code and payment address in two ways

You need to tell us which digital currency and chain network you want to use for transactions (TRC20/BEP20/OMNI/ERC20/TRX). We will launch transactions for other currencies and networks in the future, so stay tuned.

![markdown](https://doc.jayapayment.com/chinese/Chart-47f6581f.png)

## 1\. Code Examples

### The code example is for reference only. For detailed parameter description, please refer to`**请求参数说明**`

```plaintext

import com.google.gson.Gson;
import com.google.gson.JsonObject;
import java.io.IOException;
import java.security.NoSuchAlgorithmException;
import java.security.spec.InvalidKeySpecException;
import java.util.Map;
import java.util.TreeMap;
public class JayaPayDemo {
  // 测试账号
  private static final String MCH_ID = "S820211021094748000001";  // 商户号
  private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
  private static final String MCH_PRIVATE_KEY = "MIICeAIBADANBgkqhkiG9w0BAQEFAASCAmIwggJeAgEAAoGBAJU8gKFKD0luIYx7X8+JRdCIE0UDBctS6LjXxWLEv/EO7jDBTid6zYP1KmNgpd2DAWWtBFBSQ+gcNwVZZSBHJiSDqVvvJVs2FEbeBvfdv4X93+IYRAXksBasSW5Tpdshbo82pVL4V7wuKCuFLk9UxBHbpQjWAbfyF66RmwIbZD71AgMBAAECgYBjPe7UU2nDDSfmQg0++CyjNjqKRC5QPfxhH6w1uF1kMueXKJWOj42n2RutJpJmsj31nY8m0u4xpsG4HvCu/GGSFhhKZCHLvzp41oY2ubYj9nuFNU//81LycQjulWo2y0UUBY0k2piEt+SwPaiUNbT6nMxNMjlnjRe2okp/3rw+KQJBANG3YlZWoVbCEqzy64bJJLxiPsCA5ErGB0NzRGitq44xkhqGtR8ZZQyVz40pruNa58d73O2xyJSy5+fmZGn4E+sCQQC2LBnguj0CSCKub0mPDcunTTz9V79VXBBZdlB1/YGmRUx2s4sQrJNZS7rL4EqBQ3maIRnG+s+AXCSTfsYrV6CfAkEAxugnVfpelhoGepEAgNuggyivmgfl/2Gpm/jk5l/qOjib+ZrQiQmeBPzGWX4yiSM8eMDrP2sC8r5pJFMp5DRONwJBAJ4n4XuSFJ9jgwCPy3vvzSv9SYLk6E6yM9uHdUlKgoGYzk6Lh6M9QFuY/J49plFdBDiEnj16yCU3WeXXfTJpzB8CQQDMNMR/rIOTE9xGybS3mlQbt22AUnO6XhupWcckEKW4nPGxATwYBQzCY3i/9FTGN0vA+9ZPC2cwHtNxI2kXf3Vp";  // 商户私钥
  private static final String payUrl = "https://openapi.jayapayment.com/gateway/prepaidOrder";
  private static final String cashUrl = "https://openapi.jayapayment.com/gateway/cash";
  private static final String payNotify = "your notify url";
  private static final String cashNotify = "your notify url";
  public static void main(String[] args) throws Exception {
    // 代收
    pay();
  }
  private static void pay() throws Exception {
    Map<String, String> requestParams = new TreeMap<>();
    requestParams.put("merchantCode", MCH_ID);
    requestParams.put("orderType", "1"); // 订单类型（1-数字货币交易）
    requestParams.put("mchUserId", "10001"); // 商户用户ID
    requestParams.put("method", "USDT"); // 数字货币类型USDT/BTC/ETH/TRX(可不传)
    requestParams.put("orderNum", "T1642592278863"); // 商户订单号（有单模式必传，无单模式不传）
    requestParams.put("payMoney", "1.000001");  // 订单金额(最大支持6位小数)
    requestParams.put("name", "JackMa");// 客户名称
    requestParams.put("phone", "082122965511"); // 手机号
    requestParams.put("email", "test@email.com");// 客户邮箱
    requestParams.put("notifyUrl", payNotify);// 回调地址
    requestParams.put("dateTime", "20220101235959");// 时间戳 格式 yyyyMMddHHmmss
    requestParams.put("expiryPeriod", "1440"); // 过期时间 单位(分)
    requestParams.put("currency", "USDT"); // 数字货币币种(如果指定了method，则必传)
    requestParams.put("netWork", "TRC20"); // 链网络(如果指定了method，则必传)
    requestParams.put("orderVersion", "v1.0"); // 收银台版本(v1.0和v3.0属于有单模式版本;v2.0和v4.0属于无单模式)
    StringBuilder stringBuilder = new StringBuilder();
    for (String key : requestParams.keySet()) {
      stringBuilder.append(requestParams.get(key));  // 拼接参数
    }
    String keyStr = stringBuilder.toString();  // 得到待加密的字符串
    System.out.println("keyStr:" + keyStr);
    String signedStr = JayaPayRequestUtil.privateEncrypt(keyStr, JayaPayRequestUtil.getPrivateKey(MCH_PRIVATE_KEY));  // 私钥加密
    requestParams.put("sign", signedStr);
    String postJson = new Gson().toJson(requestParams);
    System.out.println("Post Json Params:" + postJson);
    String responseJson = JayaPayRequestUtil.doPost(payUrl, postJson);  // 发送 post json请求
    System.out.println("Response Msg:" + responseJson);
  }
}
```

```plaintext

<?php
    // 平台公钥，从密钥配置中获取
    // platform public key, from Secret key config
    $platPublicKey = 'MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiaKBgQCcEUIvQ/5L+SWbHOeR8VFeZvLbUk7V7OeEAQlQwIVLSZMTef3KtsOKKAsUYPf/aAcKRzZZXECODsPQiDPcdZvM/rFkgrFWkR7lPjTj5SiPxGaiK2Z2sne7A8aDF7fV/D7lfmEwNdZ7FWKVEB84/81BHnlGUwb5HpRTISG+boSO6wIDAQAB';
    // 商户私钥，商户自己生成
    // mchchant private key
    $mchPrivateKey = 'MIICdwIBADANBgkqhkiG9w0BAQEFAASCAmEwggJdAgEAAoGBAMigm7rtWnTeNagwFzGTH+Uw1ypbiy7VhIoFJbgSYSSHdCaXWdT/l2+2fQlEYgAETVZ/IXB29MCnrf3O0dwRFXiipIbsm5zyqSLiS6cKXe8zN1/PlQWUbEt5wyWm0GADB/4bV6eu6gA7sGXmjQqrzfKZkcie3aK7+7ry1NFxTI51AgMBAAECgYEAklqXQAVlt1tiSQ7L3J425jp6u6uMHN4lkYmvuleuBbfKQ1yla3wIPLYjAF+iHeEFidOz0Rb19JRdmIkHDkJoJg2W27LvO6RdUwzgRnsuA3OuNz97w08B3aXXbPmB91nTFjKSlUsbh3IQWP71noxW+iKn844EW5hC5Gvn4L3quAECQQDrz1r0VKIbBSBB2aLuz1XyD/TBT2aRhvOKf0XtTRiQhNjtJxoQmvNbbhvUwj8an7HyCuihAbdbrC2ymFFyOSDZAkEA2c4Yudi48C6COrroi1cWgPlEFeGJXP/V1k5loZ1n2vstYAGPhAB4wUnFBLDvMqaBzWJt7MRkiazT8KnBQCDY/QJAMXpNlEyZwt+deBOpO0BnwSWV7mWxmMFfImU4D+WITPbC7aexsWBBxaJh1o93XCe715RwYTAR//stj3akSDoyaQJAa4FKuxC51/Nc3Fg9R+modeiTLqmv/3NXvPvdNjRXesLX1rduex0wfVdII9ShfEKrdxDKaT9W0NyzD+r6NAkCkQJBAMAnTgPYf0f7rh417GdoP7R7Nwi8KBKwPHlmfRukibOQlKt9xjqpsKJwglLn8pcnXbYbswXIdqzuBvIGAe3OWNg=';
    // 商户ID，从商户信息中获取
    // merchent ID from idntask, from User info
    $merchantCode = 'YOUR MERCHANT ID';
    // 商户用户ID
    $mchUserIid = '100001';
    // 支付金额 pay money(最大支持6位小数)
    $payMoney = '1.000001';
    // 支付方式 参考： (USDT/BTC/ETH/TRX)
    $method = 'USDT';
    //订单类型（0-法币交易，1-数字货币交易）
    $orderType = '1';
    // 商户订单号（有单模式必传，无单模式不传）
    $orderNum = 'T'.date("YmdHis",time());
    //时间戳 格式 yyyyMMddHHmmss
    $dateTime = date("YmdHis",time());
    // 邮箱(Customer's email address)
    $email = 'test@test.com';
    // 手机号码(Customer's mobile number)
    $phone = '082112345678';
    // 在付款确认页面显示的转账对象(Display name on bank confirmation display)
    $name = 'Neo';
    // 回调地址(notify url)
    $notifyUrl = 'http://example.com/callback';
    // 订单过期时间 Order expiration time
    $expiryPeriod = '1000';
    // 数字货币币种(如果指定了method，则必传)
    $currency = 'USDT';
    // 链网络(如果指定了method，则必传)
    $netWork = 'TRC20';
    // 收银台版本(v1.0和v3.0属于有单模式版本;v2.0和v4.0属于无单模式)
    $orderVersion = 'v1.0';
    $params = array(
        'merchantCode' => $merchantCode,
        'orderType' => $orderType,
        'mchUserIid' => $mchUserIid,
        'method' => $method,
        'orderNum' => $orderNum,
        'payMoney' => $payMoney,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'notifyUrl' => $notifyUrl,
        'dateTime' => $dateTime,
        'expiryPeriod' => $expiryPeriod,
        'currency' => $currency,
        'netWork' => $netWork,
        'orderVersion' => $orderVersion
    );
    ksort($params);
    $params_str = '';
    foreach ($params as $key => $val) {
        $params_str = $params_str . $val;
    }
    $sign = pivate_key_encrypt($params_str, $mchPrivateKey);
    $params['sign'] = $sign;
    $params_string = json_encode($params);
    $url = 'https://openapi.jayapayment.com/gateway/prepaidOrder';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params_string);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Content-Length: ' . strlen($params_string))
    );
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //execute post
    $request = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if($httpCode == 200)
    {
        $result = json_decode($request, true);
        echo "platRespCode :". $result['platRespCode'] . "\n";
        echo "platRespMessage :". $result['platRespMessage'] . "\n";
        echo "mchUserIid :". $result['mchUserIid'] . "\n";
        echo "platOrderNum :". $result['platOrderNum'] . "\n";
        echo "orderNum :". $result['orderNum'] . "\n";
        echo "method :". $result['method'] . "\n";
        echo "name :". $result['name'] . "\n";
        echo "email :". $result['email'] . "\n";
        echo "vaNumber :". $result['vaNumber'] . "\n";
        echo "payMoney :". $result['payMoney'] . "\n";
        echo "payFee :". $result['payFee'] . "\n";
        echo "currency :". $result['currency'] . "\n";
        echo "netWork :". $result['netWork'] . "\n";
        echo "orderVersion :". $result['orderVersion'] . "\n";
        echo "platSign :". $result['platSign'] . "\n";
        $decryptStr = public_key_decrypt($result['platSign'], $platPublicKey);
        echo "decryptStr :". $decryptStr . "\n";
    }
    else {
        echo $httpCode;
    }
    function pivate_key_encrypt($data, $pivate_key)
    {
        $pivate_key = '-----BEGIN PRIVATE KEY-----'."\n".$pivate_key."\n".'-----END PRIVATE KEY-----';
        $pi_key = openssl_pkey_get_private($pivate_key);
        $crypto = '';
        foreach (str_split($data, 117) as $chunk) {
            openssl_private_encrypt($chunk, $encryptData, $pi_key);
            $crypto .= $encryptData;
        }
        return base64_encode($crypto);
    }
    function public_key_decrypt($data, $public_key)
    {
        $public_key = '-----BEGIN PUBLIC KEY-----'."\n".$public_key."\n".'-----END PUBLIC KEY-----';
        $data = base64_decode($data);
        $pu_key =  openssl_pkey_get_public($public_key);
        $crypto = '';
        foreach (str_split($data, 128) as $chunk) {
            openssl_public_decrypt($chunk, $decryptData, $pu_key);
            $crypto .= $decryptData;
        }
        return $crypto;
    }
```

## 2\. Request address

**We provide two modes of order collection, you can choose according to your needs:**  
**one is to obtain the wallet address through our cashier and**  
**the other is to directly request the API to obtain the wallet address**

Cashier (Mode 1): `POST https://openapi.jayapayment.com/gateway/prepaidOrder`

API (mode 2): `POST https://openapi.jayapayment.com/gateway/pay`

### **Note: Do not enter Chinese characters in any of the parameters!!!**

## 3\. Digital Collection Request Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| merchantCode | string(32) | Y   | **Merchant ID,** `**商户平台-个人中心-个人信息**`**obtained in** | S820211021094748000001 |
| orderType | string(10) | Y   | Order Type | 1-Digital Currency Trading |
| mchUserId | string(32) | Y   | **Merchant User ID (your unique user ID, please do not enter special characters, spaces, etc.)** | 100001 |
| method | string(16) | N   | \*\*Payment method  <br>1\. If you need to specify a payment method, you can select one from the sample payment method list on the right;  <br>2\. If you do not specify a payment method, you do not need to pass this parameter (only for cashier mode). You can select a payment method on our cashier page.  <br>Required for API mode | USDT  <br>BTC  <br>ETH  <br>TRX |
| currency | string(20) | N   | **Digital currency (required if payment method is specified)** | USDT |
| netWork | string(100) | N   | **Chain network (must be passed if payment method is specified)** | TRC20 |
| orderNum | string(64) | N   | **Merchant order number (must be transmitted if there is an order mode, not transmitted if there is no order mode)** | TEST123456789 |
| payMoney | int(10) | Y   | Payment amount **(maximum 6 decimal places allowed)** | 1.000001 |
| notifyUrl | string(164) | Y   | Order payment success asynchronous notification address (used to receive notifications after the order transaction is successful) | https://host:port/notifyUrl |
| dateTime | string(32) | Y   | Timestamp format: yyyyMMddHHmmss | 20190101235959 |
| expiryPeriod | int(5) | Y   | Order expiration time (unit: minutes) | 720 |
| name | string(64) | Y   | Customer Name | Jack |
| email | string(64) | Y   | User mailbox | Test@gmail.com |
| phone | string(14) | Y   | User's mobile phone number | 081234567890 |
| orderVersion | string(20) | N   | **Cashier mode must be passed**  <br>**API mode does not pass**  <br>**cashier version (v1.0 and v3.0 are single mode versions; v2.0 and v4.0 are no single mode)** | v1.0 |
| sign | string(255) | Y   | sign | fnbSOvY83pr8hXg+FdNNYi2ubQUGNv/qGYc4TjRl+XxO2jo92dyjKHFU9/4hNECilMooOcH |

## 4\. Request message example

```plaintext
{
  "merchantCode": "S82024547076582341",
  "orderType": "1",
  "mchUserId": "10001",
  "method": "USDT",
  "currency": "USDT",
  "netWork": "TRC20",
  "orderNum": "T1346856312",
  "payMoney": "1.00000001",
  "notifyUrl": "your notify url",
  "dateTime": "2022-01-01 10:55:00",
  "expiryPeriod": "1440",
  "name": "JackMa",
  "email": "test@email.com",
  "phone": "08123456789",
  "sign": "252534+FdNNYi2ubQUGNv/3534535+56546"
}
```

## 5\. Response Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| platRespCode | String | Y   | Whether the service request is successful | FAIL: Failure\\SUCCESS: Success |
| platRespMessage | String | Y   | Interface response information prompt | Request Transaction Success |
| mchUserId | String | Y   | Merchant User ID | 10001 |
| platOrderNum | String | Y   | Platform order number | PI1453242857400963072 |
| orderNum | String | Y   | Merchant order number | 23645782 |
| currency | String | Y   | Currency | USDT |
| netWork | String | Y   | Chain Network | TRC20 |
| payMoney | string | Y   | Payment amount | 1.00000001 |
| url | String | Y   | In cashier mode, return to cashier link | Returned when 'platRespCode' is 'SUCCESS' |
| inAddress | String | Y   | In API mode, returns the wallet address | Returned when 'platRespCode' is 'SUCCESS' |

## 6\. Successful response message example

```plaintext
{
  "platRespCode": "SUCCESS",
  "url": "https://openapi.jayapayment.com/cashier?orderNum=PRE1626161123977859130123",
  "mchUserId": "10001",
  "platOrderNum": "PRE16263464579134560",
  "payMoney": "1.00000000",
  "currency": "USDT",
  "netWork": "TRC20",
  "platSign": "U79dat+657456fFt6Sqmf85GCP7V5JwW1arIUwUjlGkCs3TtvHfpDVaMi2fl+cfNGYSrCOZfursVwjiwJmka+44FyaGrrEOE9tKwODiZo/2534634/y61g0D9pzH17IVcr7Mc8BrweO7X4Pw==",
  "platRespMessage": "Request Transaction Success"
}
```

### Failure response message example

```plaintext
{
    "platRespCode": "FAIL",
    "platRespMessage": "the orderNum already exists"
}
```

## 7\. Digital collection asynchronous notification

### Please note: For the current service, callback notification will only be received when the order payment is successful.

### When verifying the signature, you must use `**商户后台-收付款配置-API配置**`the provided `**平台公钥**`decryption code! ! !

### There are two special cases for digital currencies: no order mode and the payment amount does not match the order amount. To address this, we have adjusted the asynchronous notification as follows:

**1\. If it is a special case mentioned above, we will generate a new successful order notification. You need to verify the information in the notification and generate a new order;**

**2\. Check whether the order exists in your system based on the merchant order number (orderNum) notified. We recommend that you save our platform order number (platOrderNum) when the order is successfully placed for double-step verification.**

**3\. Judge based on the notification parameter specialStatus (0-default, 1-special status). If it is 1, it is judged as the special situation mentioned above.**

### After JayaPay result asynchronous notification, a response `**SUCCESS**`string is required

### Otherwise, JayaPay will continue to send 5 notifications to downstream

```plaintext

import com.google.gson.JsonObject;
public class JayaPayNotify {
    // 测试账号
    private static final String MCH_ID = "S820211021094748000001";  // 商户号
    private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
    public static void main(String[] args) throws Exception {
        // 代收
        JsonObject notifyBody = new jsonObject();
        boolean verifyResult = JayaPayRequestUtil.verifySign(notifyBody,PLAT_PUBLIC_KEY);
        if (verifyResult) {
            // ... 签名验证通过,处理正常的业务逻辑
        } else {
            // ... 签名验证错误
        }
    }
}
```

```plaintext
<?php
$res = json_decode(file_get_contents('php://input'), true);
$platSign = $res['platSign'];
unset($res['platSign']);
$public_key = 'MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQDFJ/AmUV4Z8udG8aOBUt/kEwc/DbxF5Gtfw6Y00NHQ4Pz2X2x9IxjUZxn2dnFxmrmhqKNlfwXOqyejhBzi0pSHyGoI4XP9IEfZGO6YkSb9DCY1ZxX8fDl2G+tPCbWYTVO4JutFmzTWgk1Uhhu6L9dlOMUHvZf3/6czA/a9C7azXwIDAQAB';
$decryptSign = public_key_decrypt($platSign, $public_key);
$params = $res;
ksort($params);
$params_str = '';
foreach ($params as $key => $val) {
    $params_str = $params_str . $val;
}
if($params_str == $decryptSign) {
    if($res['code'] == '00') {
        echo 'success';
    }
    else {
        echo 'fail';
    }
}
else {
    echo 'fail';
}
function public_key_decrypt($data, $public_key)
{
    $public_key = '-----BEGIN PUBLIC KEY-----'."\n".$public_key."\n".'-----END PUBLIC KEY-----';
    $data = base64_decode($data);
    $pu_key =  openssl_pkey_get_public($public_key);
    $crypto = '';
    foreach (str_split($data, 128) as $chunk) {
        openssl_public_decrypt($chunk, $decryptData, $pu_key);
        $crypto .= $decryptData;
    }
    return $crypto;
}
```

| parameter | describe | Example |
| --- | --- | --- |
| code | Response Status | 00  |
| msg | Response information | SUCCESS |
| mchUserId | Merchant User ID | 10001 |
| platOrderNum | Platform order number | BK\_1563278763273 |
| orderNum | Merchant order number | T1231511321515 |
| method | Payment Methods | USDT |
| currency | Currency | USDT |
| netWork | Chain Network | TRC20 |
| status | Payment results | INIT\_ORDER: Order initialization  <br>NO\_PAY: Not paid  <br>SUCCESS: Payment successful  <br>PAY\_CANCEL: Cancel  <br>PAY\_ERROR: Payment failed |
| payMoney | Collection amount | 100000 |
| payFee | Handling Fees | 500 |
| email | Customer Email | test@email.com |
| hashCode | Transaction Hash | 5e5c356af0ewrhgnf3d757h8a6a5506cc66354620 |
| sendAddress | Sending address | TDBbbeAB32WE576DVGE82GEC5BhsZs4 |
| specialStatus | Special status (0-default, 1-special status) | 0   |
| platSign | Platform Signature | ja6R8eukQY9jc8z |

## 8\. Asynchronous Notification Message Example

```plaintext
{
  "code": "00",
  "msg": "SUCCESS",
  "mchUserId": "100001",
  "platOrderNum": "BCA1483771634191044608",
  "orderNum": "T1642593166888",
  "method": "USDT",
  "currency": "USDT",
  "netWork": "TRC20",
  "status": "SUCCESS",
  "payMoney": "1.0000001",
  "payFee": "0.000016",
  "email": "123324234@gmail.com",
  "phone": "08123456789",
  "hashCode": "5e5c356af0ewrhgnf3d757h8a6a5506cc66354620",
  "sendAddress": "TDBbbeAB32WE576DVGE82GEC5BhsZs4",
  "specialStatus": "0",
  "platSign": "ja6R8eukQY9jc8zrhtf34654ungj7u8sdgdfjfs"
}
```

# 6\. Fiat currency payment order

## 1\. Code Examples

### The code example is for reference only. For detailed parameter description, please refer to`**请求参数说明**`

```plaintext
import com.google.gson.Gson;
import com.google.gson.JsonObject;
import java.util.Map;
import java.util.TreeMap;
public class JayaPayDemo {
  private static final String MCH_ID = "S820211021094748000001";  // 商户号
  private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
  private static final String MCH_PRIVATE_KEY = "MIICeAIBADANBgkqhkiG9w0BAQEFAASCAmIwggJeAgEAAoGBAJU8gKFKD0luIYx7X8+JRdCIE0UDBctS6LjXxWLEv/EO7jDBTid6zYP1KmNgpd2DAWWtBFBSQ+gcNwVZZSBHJiSDqVvvJVs2FEbeBvfdv4X93+IYRAXksBasSW5Tpdshbo82pVL4V7wuKCuFLk9UxBHbpQjWAbfyF66RmwIbZD71AgMBAAECgYBjPe7UU2nDDSfmQg0++CyjNjqKRC5QPfxhH6w1uF1kMueXKJWOj42n2RutJpJmsj31nY8m0u4xpsG4HvCu/GGSFhhKZCHLvzp41oY2ubYj9nuFNU//81LycQjulWo2y0UUBY0k2piEt+SwPaiUNbT6nMxNMjlnjRe2okp/3rw+KQJBANG3YlZWoVbCEqzy64bJJLxiPsCA5ErGB0NzRGitq44xkhqGtR8ZZQyVz40pruNa58d73O2xyJSy5+fmZGn4E+sCQQC2LBnguj0CSCKub0mPDcunTTz9V79VXBBZdlB1/YGmRUx2s4sQrJNZS7rL4EqBQ3maIRnG+s+AXCSTfsYrV6CfAkEAxugnVfpelhoGepEAgNuggyivmgfl/2Gpm/jk5l/qOjib+ZrQiQmeBPzGWX4yiSM8eMDrP2sC8r5pJFMp5DRONwJBAJ4n4XuSFJ9jgwCPy3vvzSv9SYLk6E6yM9uHdUlKgoGYzk6Lh6M9QFuY/J49plFdBDiEnj16yCU3WeXXfTJpzB8CQQDMNMR/rIOTE9xGybS3mlQbt22AUnO6XhupWcckEKW4nPGxATwYBQzCY3i/9FTGN0vA+9ZPC2cwHtNxI2kXf3Vp";  // 商户私钥
  private static final String cashUrl = "https://openapi.jayapayment.com/gateway/cash";
  private static final String cashNotify = "http://host:port/notify";
  public static void main(String[] args) throws Exception {
    cash();
  }
  private static void cash() throws Exception {
    Map<String, String> requestParams = new TreeMap<>();
    requestParams.put("merchantCode", MCH_ID);
    requestParams.put("orderNum", "186888188666"); // 商户订单号
    requestParams.put("method", "Transfer"); // 收款方式（Transfer）
    requestParams.put("orderType", "0"); // 订单类型（0-法币交易，1-数字货币交易）
    requestParams.put("money", "125"); // 订单金额,不支持小数位
    requestParams.put("feeType", "0");  //  手续费类型（0-帐内扣除，1-帐外扣除）
    requestParams.put("dateTime", "20200101235959");// 时间戳 格式 yyyyMMddHHmmss
    requestParams.put("number", "2021071209403321313122");     // 客户银行卡号
    requestParams.put("bankCode", "014");       // 印尼银行编码：参考附录I 代付
    requestParams.put("name", "test cash name");  // 客户名称
    requestParams.put("mobile", "082122965511"); // 客户手机号
    requestParams.put("email", "test@gmail.com"); // 客户邮箱
    requestParams.put("description", "test cash");    // 描述
    requestParams.put("notifyUrl", cashNotify);  // 回调地址
    StringBuilder stringBuilder = new StringBuilder();
    for (String key : requestParams.keySet()) {
      stringBuilder.append(requestParams.get(key));  // 拼接参数
    }
    String keyStr = stringBuilder.toString();  // 得到待加密的字符串
    System.out.println("keyStr:" + keyStr);
    String signedStr = JayaPayRequestUtil.privateEncrypt(keyStr, JayaPayRequestUtil.getPrivateKey(MCH_PRIVATE_KEY));  // 私钥加密
    requestParams.put("sign", signedStr);
    String postJson = new Gson().toJson(requestParams);
    System.out.println("Post Json Params:" + postJson);
    String responseJson = JayaPayRequestUtil.doPost(cashUrl, postJson);  // 发送 post json请求
    System.out.println("Response Msg:" + responseJson);
    boolean pass = JayaPayRequestUtil.verifySign(new Gson().fromJson(responseJson, JsonObject.class), PLAT_PUBLIC_KEY);  // 签名验证
    if (pass) {
      // ... 签名验证通过,执行正常的业务逻辑
    } else {
      // ... 签名验证错误
    }
  }
}
```

```plaintext

<?php
    // 平台公钥，从密钥配置中获取
    // platform public key, from Secret key config
    $platPublicKey = 'MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiaKBgQCcEUIvQ/5L+SWbHOeR8VFeZvLbUk7V7OeEAQlQwIVLSZMTef3KtsOKKAsUYPf/aAcKRzZZXECODsPQiDPcdZvM/rFkgrFWkR7lPjTj5SiPxGaiK2Z2sne7A8aDF7fV/D7lfmEwNdZ7FWKVEB84/81BHnlGUwb5HpRTISG+boSO6wIDAQAB';
    // 商户私钥，商户自己生成
    // mchchant private key
    $mchPrivateKey = 'MIICdwIBADANBgkqhkiG9w0BAQEFAASCAmEwggJdAgEAAoGBAMigm7rtWnTeNagwFzGTH+Uw1ypbiy7VhIoFJbgSYSSHdCaXWdT/l2+2fQlEYgAETVZ/IXB29MCnrf3O0dwRFXiipIbsm5zyqSLiS6cKXe8zN1/PlQWUbEt5wyWm0GADB/4bV6eu6gA7sGXmjQqrzfKZkcie3aK7+7ry1NFxTI51AgMBAAECgYEAklqXQAVlt1tiSQ7L3J425jp6u6uMHN4lkYmvuleuBbfKQ1yla3wIPLYjAF+iHeEFidOz0Rb19JRdmIkHDkJoJg2W27LvO6RdUwzgRnsuA3OuNz97w08B3aXXbPmB91nTFjKSlUsbh3IQWP71noxW+iKn844EW5hC5Gvn4L3quAECQQDrz1r0VKIbBSBB2aLuz1XyD/TBT2aRhvOKf0XtTRiQhNjtJxoQmvNbbhvUwj8an7HyCuihAbdbrC2ymFFyOSDZAkEA2c4Yudi48C6COrroi1cWgPlEFeGJXP/V1k5loZ1n2vstYAGPhAB4wUnFBLDvMqaBzWJt7MRkiazT8KnBQCDY/QJAMXpNlEyZwt+deBOpO0BnwSWV7mWxmMFfImU4D+WITPbC7aexsWBBxaJh1o93XCe715RwYTAR//stj3akSDoyaQJAa4FKuxC51/Nc3Fg9R+modeiTLqmv/3NXvPvdNjRXesLX1rduex0wfVdII9ShfEKrdxDKaT9W0NyzD+r6NAkCkQJBAMAnTgPYf0f7rh417GdoP7R7Nwi8KBKwPHlmfRukibOQlKt9xjqpsKJwglLn8pcnXbYbswXIdqzuBvIGAe3OWNg=';
    // 商户ID，从商户信息中获取
    // merchent ID from idntask, from User info
    $merchantCode = 'YOUR MERCHANT ID';
    // 商户订单号
    // Merchant system unique order number
    $orderNum = 'T'.date("YmdHis",time());
    // 支付方式 
    // Payment method 
    $method = 'Transfer';
    //订单类型（0-法币交易）
    $orderType = '0';
    // 出款金额 withdraw money
    $money = '20000';
    // 手续费类型（0-帐内扣除，1-帐外扣除）
    $feeType = '1';
    // 时间戳 格式 yyyyMMddHHmmss
    $dateTime = date("YmdHis",time());
    // 客户银行卡号
    $number = '123456';
    // 银行编码（详情参考文档底部）
    $bankCode = '014';
    // 在付款确认页面显示的转账对象
    // Display name on bank confirmation display
    $name = 'Neo';
    // 手机号码
    // Customer's mobile number
    $mobile = '082112345678';
    // 邮箱
    // Customer's email address
    $email = 'test@test.com';
    // 描述
    // The virtual account description
    $description = 'Test Withdraw';
    // 回调地址
    // url for callback
    $notifyUrl = 'http://example.com/callback';
    $params = array(
        'merchantCode' => $merchantCode,
        'orderType' => $orderType,
        'method' => $method,
        'orderNum' => $orderNum,
        'money' => $money,
        'feeType' => $feeType,
        'dateTime' => $dateTime,
        'number' => $number,
        'bankCode' => $bankCode,
        'name' => $name,
        'mobile' => $mobile,
        'email' => $email,
        'notifyUrl' => $notifyUrl,
        'description' => $description
    );
    ksort($params);
    $params_str = '';
    foreach ($params as $key => $val) {
        $params_str = $params_str . $val;
    }
    $sign = pivate_key_encrypt($params_str, $mchPrivateKey);
    $params['sign'] = $sign;
    $params_string = json_encode($params);
    $url = 'https://openapi.jayapayment.com/gateway/cash';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params_string);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Content-Length: ' . strlen($params_string))
    );
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //execute post
    $request = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if($httpCode == 200)
    {
        $result = json_decode($request, true);
        echo "platRespCode :". $result['platRespCode'] . "\n";
        echo "platRespMessage :". $result['platRespMessage'] . "\n";
        echo "platOrderNum :". $result['platOrderNum'] . "\n";
        echo "orderNum :". $result['orderNum'] . "\n";
        echo "status :". $result['status'] . "\n";
        echo "statusMsg :". $result['statusMsg'] . "\n";
        echo "money :". $result['money'] . "\n";
        echo "fee :". $result['fee'] . "\n";
        echo "feeType :". $result['feeType'] . "\n";
        echo "bankCode :". $result['bankCode'] . "\n";
        echo "number :". $result['number'] . "\n";
        echo "name :". $result['name'] . "\n";
        echo "description :". $result['description'] . "\n";
        echo "platSign :". $result['platSign'] . "\n";
        $decryptStr = public_key_decrypt($result['platSign'], $platPublicKey);
        echo "decryptStr :". $decryptStr . "\n";
    }
    else {
        echo $httpCode;
    }
    function pivate_key_encrypt($data, $pivate_key)
    {
        $pivate_key = '-----BEGIN PRIVATE KEY-----'."\n".$pivate_key."\n".'-----END PRIVATE KEY-----';
        $pi_key = openssl_pkey_get_private($pivate_key);
        $crypto = '';
        foreach (str_split($data, 117) as $chunk) {
            openssl_private_encrypt($chunk, $encryptData, $pi_key);
            $crypto .= $encryptData;
        }
        return base64_encode($crypto);
    }
    function public_key_decrypt($data, $public_key)
    {
        $public_key = '-----BEGIN PUBLIC KEY-----'."\n".$public_key."\n".'-----END PUBLIC KEY-----';
        $data = base64_decode($data);
        $pu_key =  openssl_pkey_get_public($public_key);
        $crypto = '';
        foreach (str_split($data, 128) as $chunk) {
            openssl_public_decrypt($chunk, $decryptData, $pu_key);
            $crypto .= $decryptData;
        }
        return $crypto;
    }
```

## 2\. Request address

`POST https://openapi.jayapayment.com/gateway/cash`

### **Note: Do not enter Chinese characters in any of the parameters!!!**

## 3\. Request Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| merchantCode | string(32) | Y   | **Merchant ID,** `**商户平台-个人中心-个人信息**`**obtained in** | S820211021094748000001 |
| orderType | string(10) | Y   | Order Type | 0-Fiat currency transactions |
| method | string(16) | Y   | Payment Methods | Transfer |
| orderNum | string(50) | Y   | Merchant order number | 10000001 |
| money | string(16) | Y   | **Payment amount (decimal points are not supported, please do not enter decimals)** | 150,000 |
| feeType | String(1) | Y   | Fee Type | 0: deducted from the payment amount, 1: handling fee is calculated separately |
| bankCode | string(32) | Y   | Bank Number | 014 (Refer to Appendix II BankCode Directory) |
| number | string(50) | Y   | Customer bank card number | 12312431241 |
| name | String(50) | Y   | Customer Name | Jack |
| mobile | string(14) | Y   | User's mobile phone number | 081234567890 |
| email | string(64) | Y   | User mailbox | Test@gmail.com |
| notifyUrl | string(164) | Y   | callback address | http://notify.com |
| dateTime | string(32) | Y   | Timestamp format: yyyyMMddHHmmss | 20200101235959 |
| description | string(255) | Y   | Return by request parameters | Pay orders on behalf of others |
| sign | string | Y   | sign | Yg+ePvTFhiRrARcZKBcRG0l89rqisPIuZQStYqBIwSMPaqvqbc3dFevgS9jt |

## 4\. Request message example

```plaintext
{
  "merchantCode": "S820211021094748000001",
  "orderType": "0",
  "method": "Transfer",
  "orderNum": "186888188666",
  "money": "50000",
  "feeType": "1",
  "bankCode": "014",
  "number": "2021071209403321313122",
  "name": "test cash name",
  "mobile": "082122965511",
  "email": "test@gmail.com",
  "notifyUrl": "your notify url",
  "dateTime": "2021-07-12 09:41:00",
  "description": "test cash",
  "sign": "Yg+ePvTFhiRrARcZKBcRG0l89rqisPIuZQStYqBIwSMPaqwH77qRXI1J+jElOBpa"
}
```

## 5\. Response Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| platRespCode | String | Y   | Whether the service request is successful | FAIL: Failure\\SUCCESS: Success |
| platRespMessage | String | Y   | Interface response information prompt | Request successful |
| platOrderNum | String | Y   | Platform order number | PI1453242857400963072 |
| orderNum | String | Y   | Merchant order number | 23645782 |
| status | int | Y   | Order Status | 0-pending  <br>1-processing  <br>2-payment successful  <br>4-payment failed  <br>5-bank payment in progress |
| statusMsg | String | Y   | Order status information | Apply |
| money | string | Y   | Payment amount | 150,000 |
| fee | String | Y   | Fee Amount | 12.25 |
| feeType | String | Y   | Fee Type | 0: Deducted within the order, 1: Handling fee calculated separately |
| bankCode | String | N   | Bank Number | 014 (Refer to Appendix II BankCode section) |
| number | String | Y   | Customer bank card number | 12312431241 |
| name | String | Y   | Customer Name | Jack |
| description | String | Y   | Return by request parameters | Pay orders on behalf of others |
| platSign | String | Y   | sign | PI1453242857400963072 |

## 6\. Payment Response Message Example

```plaintext
{
  "platRespCode": "SUCCESS",
  "platRespMessage": "Request success",
  "platOrderNum": "W0620220119174331000001",
  "orderNum": "186888188666",
  "status": 0,
  "statusMsg": "Apply",
  "money": "50000",
  "fee": "7",
  "feeType": "0",
  "bankCode": "014",
  "number": "2021071209403321313122",
  "name": "test cash name",
  "description": "test cash",
  "platSign": "E5uNF7B9NXyhtlRo2I7/KVHN4Sbz0c3VbwCLpH3vjUpv6Cai+bmJA/Q8dVE2RJRe1+dsbzg=="
}
```

## 7\. Payment asynchronous notification

### When verifying the signature, you must use `**商户后台-收付款配置-API配置**`the provided `**平台公钥**`decryption code! ! !

#### After JayaPay result asynchronous notification, you need to respond to `**SUCCESS**`the string

#### Otherwise, JayaPay will continue to initiate 5 notifications to the downstream.

| parameter | describe | Example |
| --- | --- | --- |
| platOrderNum | Platform order number | BK\_1563278763273 |
| orderNum | Merchant order number | T1231511321515 |
| money | Payment amount | 100000 (decimal point not supported) |
| feeType | Order result status | Fee type, 0: deducted within the order  <br>1: Fee calculated separately |
| fee | Handling Fees | 500 |
| name | Customer Name | Neo |
| number | Customer bank card number | 45649849659456 |
| bankCode | Receipt bank | 014 (Refer to Appendix II BankCode section) |
| status | Order Status | 0-pending  <br>1-processing  <br>2-payment successful  <br>4-payment failed  <br>5-bank payment in progress |
| statusMsg | Order status description | Payout Success |
| description | Order Description | Merchant uploads the original return |
| platSign | Platform Signature | ja6R8eukQY9jc8... |

### 8\. Asynchronous Notification Message Example

```plaintext
{
  "platOrderNum": "W0620220119174331000001",
  "orderNum": "186888188666",
  "money": "50000",
  "fee": "7",
  "feeType": "0",
  "name": "test cash name",
  "number": "2021071209403321313122",
  "bankCode": "014",
  "status": "2",
  "statusMsg": "SUCCESS",
  "description": "test cash",
  "platSign": "LGEpz2LjbZ6Iyvn+zLc/+t26AaH0aEhHVD62lSCdo6XIkAg86AUncCvmym62wVoE3r2+dHnv27qi/01UQDcqFK8DYioRCcydYSjB4QRVezG3fcZlhWrACmWGacnXkE7p5zChL7pK5h0HuBhbo1zKt4FunQR6QMmcBVfv7YfB3W0"
}
```

# 7\. Digital payment order

Payment orders support transactions in fiat currency and digital currency (USDT/BTC/ETH/TRX). If you want to trade in digital currency, please set orderType=1 and enter the corresponding currency and network. When trading in digital currency, the currency and network are required. You need to tell us which digital currency and network (TRC20/BEP20/OMNI/ERC20/TRX) you want to trade in. When trading in digital currency, you need to enter your inAddress to receive the digital currency. We will launch transactions in other currencies and networks in the future, so stay tuned.

## 1\. Code Examples

### The code example is for reference only. For detailed parameter description, please refer to`**请求参数说明**`

```plaintext
import com.google.gson.Gson;
import com.google.gson.JsonObject;
import java.util.Map;
import java.util.TreeMap;
public class JayaPayDemo {
  private static final String MCH_ID = "S820211021094748000001";  // 商户号
  private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
  private static final String MCH_PRIVATE_KEY = "MIICeAIBADANBgkqhkiG9w0BAQEFAASCAmIwggJeAgEAAoGBAJU8gKFKD0luIYx7X8+JRdCIE0UDBctS6LjXxWLEv/EO7jDBTid6zYP1KmNgpd2DAWWtBFBSQ+gcNwVZZSBHJiSDqVvvJVs2FEbeBvfdv4X93+IYRAXksBasSW5Tpdshbo82pVL4V7wuKCuFLk9UxBHbpQjWAbfyF66RmwIbZD71AgMBAAECgYBjPe7UU2nDDSfmQg0++CyjNjqKRC5QPfxhH6w1uF1kMueXKJWOj42n2RutJpJmsj31nY8m0u4xpsG4HvCu/GGSFhhKZCHLvzp41oY2ubYj9nuFNU//81LycQjulWo2y0UUBY0k2piEt+SwPaiUNbT6nMxNMjlnjRe2okp/3rw+KQJBANG3YlZWoVbCEqzy64bJJLxiPsCA5ErGB0NzRGitq44xkhqGtR8ZZQyVz40pruNa58d73O2xyJSy5+fmZGn4E+sCQQC2LBnguj0CSCKub0mPDcunTTz9V79VXBBZdlB1/YGmRUx2s4sQrJNZS7rL4EqBQ3maIRnG+s+AXCSTfsYrV6CfAkEAxugnVfpelhoGepEAgNuggyivmgfl/2Gpm/jk5l/qOjib+ZrQiQmeBPzGWX4yiSM8eMDrP2sC8r5pJFMp5DRONwJBAJ4n4XuSFJ9jgwCPy3vvzSv9SYLk6E6yM9uHdUlKgoGYzk6Lh6M9QFuY/J49plFdBDiEnj16yCU3WeXXfTJpzB8CQQDMNMR/rIOTE9xGybS3mlQbt22AUnO6XhupWcckEKW4nPGxATwYBQzCY3i/9FTGN0vA+9ZPC2cwHtNxI2kXf3Vp";  // 商户私钥
  private static final String cashUrl = "https://openapi.jayapayment.com/gateway/cash";
  private static final String cashNotify = "http://host:port/notify";
  public static void main(String[] args) throws Exception {
    cash();
  }
  private static void cash() throws Exception {
    Map<String, String> requestParams = new TreeMap<>();
    requestParams.put("merchantCode", MCH_ID);
    requestParams.put("orderType", "1"); // 订单类型（1-数字货币交易）
    requestParams.put("method", "USDT"); // 收款方式（USDT/BTC/ETH/TRX）
    requestParams.put("orderNum", "186888188666"); // 商户订单号
    requestParams.put("money", "1.000001"); // 订单金额,最大支持6位小数
    requestParams.put("feeType", "1");  //  手续费类型（0：代付金额内扣除，1：手续费另计）
    requestParams.put("dateTime", "20200101235959");// 时间戳 格式 yyyyMMddHHmmss
    requestParams.put("name", "test cash name");  // 客户名称
    requestParams.put("mobile", "082122965511"); // 客户手机号
    requestParams.put("email", "test@gmail.com"); // 客户邮箱
    requestParams.put("notifyUrl", cashNotify);  // 回调地址
    requestParams.put("currency", "USDT"); // 数字货币币种(当orderType=1(数字货币交易)时，是必填项，否则会无法完成交易)
    requestParams.put("netWork", "TRC20"); // 链网络(当orderType=1(数字货币交易)时，是必填项，否则无法完成交易)
    requestParams.put("inAddress", "zkif74bhvkf8934rgg6"); // 入账地址(当orderType=1(数字货币交易)时，是必填项，否则无法完成交易)
    StringBuilder stringBuilder = new StringBuilder();
    for (String key : requestParams.keySet()) {
      stringBuilder.append(requestParams.get(key));  // 拼接参数
    }
    String keyStr = stringBuilder.toString();  // 得到待加密的字符串
    System.out.println("keyStr:" + keyStr);
    String signedStr = JayaPayRequestUtil.privateEncrypt(keyStr, JayaPayRequestUtil.getPrivateKey(MCH_PRIVATE_KEY));  // 私钥加密
    requestParams.put("sign", signedStr);
    String postJson = new Gson().toJson(requestParams);
    System.out.println("Post Json Params:" + postJson);
    String responseJson = JayaPayRequestUtil.doPost(cashUrl, postJson);  // 发送 post json请求
    System.out.println("Response Msg:" + responseJson);
    boolean pass = JayaPayRequestUtil.verifySign(new Gson().fromJson(responseJson, JsonObject.class), PLAT_PUBLIC_KEY);  // 签名验证
    if (pass) {
      // ... 签名验证通过,执行正常的业务逻辑
    } else {
      // ... 签名验证错误
    }
  }
}
```

## 2\. Request address

`POST https://openapi.jayapayment.com/gateway/cash`

### **Note: Do not enter Chinese characters in any of the parameters!!!**

## 3\. Request Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| merchantCode | string(32) | Y   | **Merchant ID,** `**商户平台-个人中心-个人信息**`**obtained in** | S820211021094748000001 |
| orderType | string(10) | Y   | Order Type | 1-Digital Currency Trading |
| method | string(16) | Y   | Payment Methods | USDT  <br>BTC  <br>ETH  <br>TRX |
| orderNum | string(50) | Y   | Merchant order number | 186888188666 |
| money | string(32,8) | Y   | Payment amount | 1.000001 **(supports up to 6 decimal places) If feeType is 0, because of the handling fee, please pay the order with 3 decimal places first.** |
| feeType | String(1) | Y   | Fee Type | 0: Deducted from the payment amount  <br>1: Handling fee is calculated separately |
| name | String(50) | Y   | Customer Name | Jack |
| mobile | string(14) | Y   | User's mobile phone number | 081234567890 |
| email | string(64) | Y   | User mailbox | Test@gmail.com |
| notifyUrl | string(164) | Y   | callback address | https://\*\*\*.com |
| dateTime | string(32) | Y   | Timestamp format: yyyyMMddHHmmss | 20200101235959 |
| currency | string(20) | Y   | Digital currency | USDT |
| netWork | string(100) | Y   | Chain Network | TRC20 |
| inAddress | string(255) | Y   | Deposit address | vboj3457vbiae5y35y |

## 4\. Request message example

```plaintext
{
  "merchantCode": "S820211021094748000001",
  "orderType": "1",
  "method": "USDT",
  "orderNum": "186888188666",
  "money": "1.00000001",
  "feeType": "1",
  "name": "test cash name",
  "mobile": "082122965511",
  "email": "test@gmail.com",
  "notifyUrl": "your notify url",
  "dateTime": "2021-07-12 09:41:00",
  "currency": "USDT",
  "netWork": "TRC20",
  "inAddress": "vboj3457vbiae5y35y",
  "sign": "Yg+ePvTFhiRrARcZKBcRG0l89rqisPIuZQStYqBIwSMPaqwH77qRXI1J+jElOBpa"
}
```

## 5\. Response Parameters

| parameter | type | describe | Example |
| --- | --- | --- | --- |
| platRespCode | String | Whether the service request is successful | FAIL: Failure\\SUCCESS: Success |
| platRespMessage | String | Interface response information prompt | Request successful |
| platOrderNum | String | Platform order number | PI1453242857400963072 |
| status | String | Order Status | 0   |
| statusMsg | String | Order status information | Apply |
| orderNum | String | Merchant order number | 23645782 |
| money | string | Payment amount | 1.00000001 |
| fee | String | Fee Amount | 12.25 |
| feeType | String | Fee Type | 0: Deducted from the payment amount  <br>1: Handling fee is calculated separately |
| name | String | Customer Name | Jack |
| currency | string | Digital currency | USDT |
| netWork | string | Chain Network | TRC20 |
| platSign | String | sign | PI1453242857400963072 |

## 6\. Response message example

```plaintext
{
  "platRespCode": "SUCCESS",
  "platRespMessage": "Request success",
  "platOrderNum": "W0620220119174331000001",
  "orderNum": "186888188666",
  "status": "0",
  "statusMsg": "Apply",
  "money": "1.00000001",
  "fee": "7",
  "feeType": "1",
  "currency": "USDT",
  "netWork": "TRC20",
  "platSign": "E5uNF7B9NXyhtlRo2I7/KVHN4Sbz0c3VbwCLpH3vjUpv6Cai+bmJA/Q8dVE2RJRe1+dsbzg=="
}
```

## 7\. Digital payment asynchronous notification

#### After receiving the result asynchronous notification, you need to respond `**SUCCESS**`with a string, without quotes, and not in JSON format.  
 

#### Otherwise, JayaPay will continue to initiate 5 notifications to the downstream.

| parameter | describe | Example |
| --- | --- | --- |
| platOrderNum | Platform order number | BK\_1563278763273 |
| orderNum | Merchant order number | T1231511321515 |
| money | Payment amount | 1.000001 (supports up to 6 decimal places) |
| feeType | Order result status | Fee type, 0: deducted from the payment amount, 1: Fee calculated separately |
| fee | Handling Fees | 500 |
| currency | Currency | USDT |
| netWork | Chain Network | TRC20 |
| name | Customer Name | Neo |
| status | Order Status | 0-pending  <br>1-processing  <br>2-payment successful  <br>4-payment failed  <br>5-bank payment in progress |
| statusMsg | Order status description | Payout Success |
| hashCode | Transaction Hash | 5e5c356af0ewrhgnf3d757h8a6a5506cc66354620 |
| inAddress | Receiving Address | TDBbbeAB32WE576DVGE82GEC5BhsZs4 |
| sendAddress | Sending address | TDBbbeAB32WE576DVGE82GEC5BhsZs4 |
| platSign | Platform Signature | ja6R8eukQY9jc8... |

## 8\. Asynchronous Notification Message Example

```plaintext
{
  "platOrderNum": "W0620220119174331000001",
  "orderNum": "186888188666",
  "money": "1.00000001",
  "fee": "0.0001",
  "feeType": "1",
  "currency": "USDT",
  "netWork": "TRC20",
  "name": "test cash name",
  "status": "2",
  "statusMsg": "SUCCESS",
  "hashCode": "5e5c356af0ewrhgnf3d757h8a6a5506cc66354620",
  "inAddress": "Twrgtehsd576gsdre876d2545C5Br23324",
  "sendAddress": "TDBbbeAB32WE576DVGE82GEC5BhsZs4",
  "platSign": "LGEpz2LjbZ6Iyvn+zLc/+t26AaH0aEhHVD62lSCdo6XIkAg86AUncCvmym62wVoE3r2+dHnv27qi/01UQDcqFK8DYioRCcydYSjB4QRVezG3fcZlhWrACmWGacnXkE7p5zChL7pK5h0HuBhbo1zKt4FunQR6QMmcBVfv7YfB3W0"
}
```

# 8\. Order Inquiry

## 1\. Order Inquiry

```plaintext

import com.google.gson.JsonObject;
public class OrderQuery {
  // 测试账号
  private static final String MCH_ID = "S820211021094748000001";  // 商户号
  private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
  private static final String MCH_PRIVATE_KEY = "MIICeAIBADANBgkqhkiG9w0BAQEFAASCAmIwggJeAgEAAoGBAJU8gKFKD0luIYx7X8+JRdCIE0UDBctS6LjXxWLEv/EO7jDBTid6zYP1KmNgpd2DAWWtBFBSQ+gcNwVZZSBHJiSDqVvvJVs2FEbeBvfdv4X93+IYRAXksBasSW5Tpdshbo82pVL4V7wuKCuFLk9UxBHbpQjWAbfyF66RmwIbZD71AgMBAAECgYBjPe7UU2nDDSfmQg0++CyjNjqKRC5QPfxhH6w1uF1kMueXKJWOj42n2RutJpJmsj31nY8m0u4xpsG4HvCu/GGSFhhKZCHLvzp41oY2ubYj9nuFNU//81LycQjulWo2y0UUBY0k2piEt+SwPaiUNbT6nMxNMjlnjRe2okp/3rw+KQJBANG3YlZWoVbCEqzy64bJJLxiPsCA5ErGB0NzRGitq44xkhqGtR8ZZQyVz40pruNa58d73O2xyJSy5+fmZGn4E+sCQQC2LBnguj0CSCKub0mPDcunTTz9V79VXBBZdlB1/YGmRUx2s4sQrJNZS7rL4EqBQ3maIRnG+s+AXCSTfsYrV6CfAkEAxugnVfpelhoGepEAgNuggyivmgfl/2Gpm/jk5l/qOjib+ZrQiQmeBPzGWX4yiSM8eMDrP2sC8r5pJFMp5DRONwJBAJ4n4XuSFJ9jgwCPy3vvzSv9SYLk6E6yM9uHdUlKgoGYzk6Lh6M9QFuY/J49plFdBDiEnj16yCU3WeXXfTJpzB8CQQDMNMR/rIOTE9xGybS3mlQbt22AUnO6XhupWcckEKW4nPGxATwYBQzCY3i/9FTGN0vA+9ZPC2cwHtNxI2kXf3Vp";  // 商户私钥
  private static final String orderQueryUrl = "https://openapi.jayapayment.com/gateway/query";
  public static void main(String[] args) throws Exception {
    // 代收
    query();
  }
  private static void query() throws Exception {
    Map<String, String> requestParams = new TreeMap<>();
    requestParams.put("merchantCode", MCH_ID);
    requestParams.put("queryType", "CASH_QUERY"); // 支付渠道
    requestParams.put("orderNum", "186888188666"); // 商户订单号
    requestParams.put("platOrderNum", "PRE186888188666"); // 平台订单号
    requestParams.put("dateTime", "20220101105500");// 时间戳 格式 yyyyMMddHHmmss
    StringBuilder stringBuilder = new StringBuilder();
    for (String key : requestParams.keySet()) {
      stringBuilder.append(requestParams.get(key));  // 拼接参数
    }
    String keyStr = stringBuilder.toString();  // 得到待加密的字符串
    System.out.println("keyStr:" + keyStr);
    String signedStr = JayaPayRequestUtil.privateEncrypt(keyStr, JayaPayRequestUtil.getPrivateKey(MCH_PRIVATE_KEY));  // 私钥加密
    requestParams.put("sign", signedStr);
    String postJson = new Gson().toJson(requestParams);
    System.out.println("Post Json Params:" + postJson);
    String responseJson = JayaPayRequestUtil.doPost(orderQueryUrl, postJson);  // 发送 post json请求
    System.out.println("Response Msg:" + responseJson);
  }
}
```

### Request address

`POST https://openapi.jayapayment.com/gateway/query`

### Note: Either the merchant order number or the platform order number must be passed, or both can be passed.

### Request Parameters

| parameter | Is it required? (Y-Yes, N-No) | type | describe | Example |
| --- | --- | --- | --- | --- |
| merchantCode | Y   | string(32) | **Merchant ID,** `**商户平台-个人中心-个人信息**`**obtained in** | S820190712000002 |
| queryType | Y   | string(16) | Query Type | Collection: ORDER\_QUERY  <br>Payment: CASH\_QUERY |
| orderNum | Y   | string(64) | Merchant order number | T1231511321515 |
| platOrderNum | Y   | string(64) | Platform order number | PRE1234567890 |
| dateTime | Y   | string(18) | Timestamp | 20191018105510 yyyy-MM-dd HH:mm:ss |
| sign | Y   | string | RSA Signature | ja6R8eukQ... |

### Response Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| success | BOOLEAN | Y   | Interface response | true/false |
| code | int | Y   | Interface response code | 1000 means the query is successful, and all others mean the query failed. |
| message | String | Y   | Interface response information | Return specific response information |
| data | Json | Y   | Interface response parameters | The following parameters are returned in data, or null if failed |
| msg | String | Y   | Order status details | Request Transaction Success |
| platOrderNum | String | Y   | Platform order number | PI1453242857400963072 |
| amount | String | Y   | Payment amount | 1500 |
| fee | string | Y   | Fee Amount | 5   |
| orderNum | String | Y   | Merchant order number | 23645782 |
| inAddress | string | N   | Deposit address | TLRx8JXsDidC7PYVLmeD6Bhk5k5CUjnPV3 |
| sendAddress | String | N   | Outgoing Address | TLRx8JcxDidC7PYVLmeD6Bhk5k5CUjnPV3 |
| platRespCode | String | Y   | Whether the service request is successful | FAIL: Failure\\SUCCESS: Success |
| platRespMessage | String | Y   | Interface response information prompt | Request Transaction Success |
| status | int/String | Y   | Order Status | **The collection status returns a string type, and the payment status returns an int type** |

## 2\. Request message example

```plaintext
{
  "dateTime": "20220101105500",
  "merchantCode": "S820211021094748000001",
  "orderNum": "T1642593166888",
  "platOrderNum": "PRE1642593166888",
  "queryType": "ORDER_QUERY",
  "sign": "lGw1OJcuUL0MGaIq44U2u2bFM5dalJJuT/G6mQWbIBT9dmVAJaLwR125emPDXYYSdnOtNxja86A2VJJLf40BCg2HevHolebvt2ay3ukCQaUhwNkIGz4KF0Ud+XMUA36LoFTWZbDYv9y8vgCnWxwZFKj7ePrfLxc+TA7jpqv65lQ\u003d"
}
```

## 3\. Collection order query response message example

```plaintext
{
  "success": true,
  "code": 1000,
  "message": "Success",
  "data": {
    "msg": "Payment Success",
    "platOrderNum": "BCA1483771634191044608",
    "amount": "150",
    "fee": "16",
    "orderNum": "T1642593166888",
    "platRespCode": "SUCCESS",
    "platRespMessage": "success",
    "status": "SUCCESS"
  }
}
```

## 4\. Payment order query response message example

```plaintext
{
  "success": true,
  "code": 1000,
  "message": "Success",
  "data": {
    "msg": "test cash",
    "platOrderNum": "W0620220119174331000001",
    "amount": "125",
    "fee": "7",
    "orderNum": "186888188666",
    "platRespCode": "SUCCESS",
    "platRespMessage": "success",
    "status": 2
  }
}
```

# IX. Bank Account Inquiry

## 1\. Bank account inquiry

```plaintext

import com.google.gson.JsonObject;
public class OrderQuery {
  // 测试账号
  private static final String MCH_ID = "S820211021094748000001";  // 商户号
  private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
  private static final String MCH_PRIVATE_KEY = "MIICeAIBADANBgkqhkiG9w0BAQEFAASCAmIwggJeAgEAAoGBAJU8gKFKD0luIYx7X8+JRdCIE0UDBctS6LjXxWLEv/EO7jDBTid6zYP1KmNgpd2DAWWtBFBSQ+gcNwVZZSBHJiSDqVvvJVs2FEbeBvfdv4X93+IYRAXksBasSW5Tpdshbo82pVL4V7wuKCuFLk9UxBHbpQjWAbfyF66RmwIbZD71AgMBAAECgYBjPe7UU2nDDSfmQg0++CyjNjqKRC5QPfxhH6w1uF1kMueXKJWOj42n2RutJpJmsj31nY8m0u4xpsG4HvCu/GGSFhhKZCHLvzp41oY2ubYj9nuFNU//81LycQjulWo2y0UUBY0k2piEt+SwPaiUNbT6nMxNMjlnjRe2okp/3rw+KQJBANG3YlZWoVbCEqzy64bJJLxiPsCA5ErGB0NzRGitq44xkhqGtR8ZZQyVz40pruNa58d73O2xyJSy5+fmZGn4E+sCQQC2LBnguj0CSCKub0mPDcunTTz9V79VXBBZdlB1/YGmRUx2s4sQrJNZS7rL4EqBQ3maIRnG+s+AXCSTfsYrV6CfAkEAxugnVfpelhoGepEAgNuggyivmgfl/2Gpm/jk5l/qOjib+ZrQiQmeBPzGWX4yiSM8eMDrP2sC8r5pJFMp5DRONwJBAJ4n4XuSFJ9jgwCPy3vvzSv9SYLk6E6yM9uHdUlKgoGYzk6Lh6M9QFuY/J49plFdBDiEnj16yCU3WeXXfTJpzB8CQQDMNMR/rIOTE9xGybS3mlQbt22AUnO6XhupWcckEKW4nPGxATwYBQzCY3i/9FTGN0vA+9ZPC2cwHtNxI2kXf3Vp";  // 商户私钥
  private static final String orderQueryUrl = "https://openapi.jayapayment.com/gateway/verify";
  public static void main(String[] args) throws Exception {
    query();
  }
  private static void query() throws Exception {
    Map<String, String> requestParams = new TreeMap<>();
    requestParams.put("merchantCode", MCH_ID);
    requestParams.put("bankCode", "014"); // 银行编码（参考文档最后的银行编码列表）
    requestParams.put("accountNumber", "08123456789"); // 银行卡号
    requestParams.put("dateTime", "20220101105500");// 时间戳 格式 yyyyMMddHHmmss
    StringBuilder stringBuilder = new StringBuilder();
    for (String key : requestParams.keySet()) {
      stringBuilder.append(requestParams.get(key));  // 拼接参数
    }
    String keyStr = stringBuilder.toString();  // 得到待加密的字符串
    System.out.println("keyStr:" + keyStr);
    String signedStr = JayaPayRequestUtil.privateEncrypt(keyStr, JayaPayRequestUtil.getPrivateKey(MCH_PRIVATE_KEY));  // 私钥加密
    requestParams.put("sign", signedStr);
    String postJson = new Gson().toJson(requestParams);
    System.out.println("Post Json Params:" + postJson);
    String responseJson = JayaPayRequestUtil.doPost(orderQueryUrl, postJson);  // 发送 post json请求
    System.out.println("Response Msg:" + responseJson);
  }
}
```

### Request address

`POST https://openapi.jayapayment.com/gateway/verify`

### Note: The accuracy of the account verification interface is not completely accurate and there is a certain degree of error. Failure in verification does not necessarily mean that the account is unavailable. Please use it with caution!!!

### Request Parameters

| parameter | type | describe | Example |
| --- | --- | --- | --- |
| merchantCode | string(32) | **Merchant ID,** `**商户平台-个人中心-个人信息**`**obtained in** | S820211021094748000001 |
| bankCode | string(32) | Bank code (refer to the bank code list at the end of the document) | 014 |
| accountNumber | string(30) | Bank card number | 08123456789 |
| dateTime | string(32) | Timestamp | 20220101105500 yyyy-MM-dd HH:mm:ss |
| sign | string | RSA Signature | ja6R8eukQ... |

### Response Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| platRespCode | String | Y   | Whether the service request is successful | FAIL: Failure\\SUCCESS: Success |
| platRespMessage | String | Y   | Interface response information prompt | Request Transaction Success |
| accountName | String | Y   | Account Name | OKTAVIANE KAEMPE |

## 2\. Request message example

```plaintext
{
  "dateTime": "20220101105500",
  "bankCode": "014",
  "merchantCode": "S820211021094748000001",
  "sign": "X/o+IQUzLJqYe9Feid9Uww72mJGOvhJS9dps+EBO7oSWh1P4gboeIfGjVggYViuYsFgYgYR/DZGJEIfo1EUChrZyVZnzGHtd61QhOqRmXCtAwfMGlDgBerEGEl6/JMKmcJbFEjxxJf8fl9HzVUp0T+Q6W5kR/9yWPT7Aask7V7k=",
  "accountNumber": "08123456789"
}
```

## 3\. Response message example

```plaintext
{
  "accountName": "OKTAVIANE KAEMPE",
  "platRespCode": "SUCCESS",
  "platRespMessage": "SUCCESS"
}
```

# 10\. Account Balance Inquiry

## 1\. Account balance inquiry

```plaintext

import com.google.gson.JsonObject;
public class OrderQuery {
  // 测试账号
  private static final String MCH_ID = "S820211021094748000001";  // 商户号
  private static final String PLAT_PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC2JoMfFqLsSJjAiCahEnlP3aRj8yCT+WHzR+VvPBTw9S1i7iYWb+MY09CG/HYuHF4+IxshXDJygmndxKf/esuwPybS8mAd//yubHpmZsmBqg1FffT8VH1APa6ZRWASUp4U01ZrbCCp35QA8FuWrJGMJxGx4xk7KUtV2yujxC8noQIDAQAB";  // 平台公钥
  private static final String MCH_PRIVATE_KEY = "MIICeAIBADANBgkqhkiG9w0BAQEFAASCAmIwggJeAgEAAoGBAJU8gKFKD0luIYx7X8+JRdCIE0UDBctS6LjXxWLEv/EO7jDBTid6zYP1KmNgpd2DAWWtBFBSQ+gcNwVZZSBHJiSDqVvvJVs2FEbeBvfdv4X93+IYRAXksBasSW5Tpdshbo82pVL4V7wuKCuFLk9UxBHbpQjWAbfyF66RmwIbZD71AgMBAAECgYBjPe7UU2nDDSfmQg0++CyjNjqKRC5QPfxhH6w1uF1kMueXKJWOj42n2RutJpJmsj31nY8m0u4xpsG4HvCu/GGSFhhKZCHLvzp41oY2ubYj9nuFNU//81LycQjulWo2y0UUBY0k2piEt+SwPaiUNbT6nMxNMjlnjRe2okp/3rw+KQJBANG3YlZWoVbCEqzy64bJJLxiPsCA5ErGB0NzRGitq44xkhqGtR8ZZQyVz40pruNa58d73O2xyJSy5+fmZGn4E+sCQQC2LBnguj0CSCKub0mPDcunTTz9V79VXBBZdlB1/YGmRUx2s4sQrJNZS7rL4EqBQ3maIRnG+s+AXCSTfsYrV6CfAkEAxugnVfpelhoGepEAgNuggyivmgfl/2Gpm/jk5l/qOjib+ZrQiQmeBPzGWX4yiSM8eMDrP2sC8r5pJFMp5DRONwJBAJ4n4XuSFJ9jgwCPy3vvzSv9SYLk6E6yM9uHdUlKgoGYzk6Lh6M9QFuY/J49plFdBDiEnj16yCU3WeXXfTJpzB8CQQDMNMR/rIOTE9xGybS3mlQbt22AUnO6XhupWcckEKW4nPGxATwYBQzCY3i/9FTGN0vA+9ZPC2cwHtNxI2kXf3Vp";  // 商户私钥
  private static final String orderQueryUrl = "https://openapi.jayapayment.com/gateway/interface/getBalance";
  public static void main(String[] args) throws Exception {
    query();
  }
  private static void query() throws Exception {
    Map<String, String> requestParams = new TreeMap<>();
    requestParams.put("merchantCode", MCH_ID);
    requestParams.put("currency", "IDR"); // 币种（IDR）
    StringBuilder stringBuilder = new StringBuilder();
    for (String key : requestParams.keySet()) {
      stringBuilder.append(requestParams.get(key));  // 拼接参数
    }
    String keyStr = stringBuilder.toString();  // 得到待加密的字符串
    System.out.println("keyStr:" + keyStr);
    String signedStr = RequestUtil.privateEncrypt(keyStr, RequestUtil.getPrivateKey(MCH_PRIVATE_KEY));  // 私钥加密
    requestParams.put("sign", signedStr);
    String postJson = new Gson().toJson(requestParams);
    System.out.println("Post Json Params:" + postJson);
    String responseJson = RequestUtil.doPost(orderQueryUrl, postJson);  // 发送 post json请求
    System.out.println("Response Msg:" + responseJson);
  }
}
```

### Request address

`POST https://openapi.jayapayment.com/gateway/interface/getBalance`

### Request Parameters

| parameter | Required | type | describe | Example |
| --- | --- | --- | --- | --- |
| merchantCode | Y   | string(32) | **Merchant ID,** `**商户平台-个人中心-个人信息**`**obtained in** | S820211021094748000001 |
| currency | N   | string(20) | Currency | IDR (balances in all currencies are not displayed) |
| sign | Y   | string | RSA Signature | ja6R8eukQ... |

### Response Parameters

| parameter | type | Required | describe | Example |
| --- | --- | --- | --- | --- |
| success | BOOLEAN | Y   | Interface response | true/false |
| code | int | Y   | Interface response code | 1000 means the query is successful, and all others mean the query failed. |
| message | String | Y   | Interface response information | Return specific response information |
| data | Json | Y   | Interface response parameters | The following parameters are returned in data, or null if failed |
| mchId | String | Y   | Merchant ID | S8202110212321300001 |
| mchName | String | Y   | Merchant Name | test |
| mchNo | String | Y   | Merchant Number | TP123 |
| currency | string | Y   | Currency | IDR |
| balance | String | Y   | Available balance | 1000.00 |
| freeze | String | Y   | Freeze Balance | 10.00 |
| waitingSettleAmount | String | Y   | Amount to be settled | 200.00 |
| freezeWaitingSettleAmount | String | Y   | Freeze the amount to be settled | 100.00 |
| totalAmount | String | Y   | Total amount (available balance + frozen balance + pending settlement amount + frozen pending settlement amount) | 20000.00 |

## 2\. Request message example

```plaintext
{
  "merchantCode": "S8202110212321300001",
  "currency": "IDR",
  "sign": "X/o+IQUzLJqYe9Feid9Uww72mJGOvhJSJEIfo1EUChrZyVZnzGHtd61QhOqRmXCtAwk7V7k="
}
```

## 3\. Response message example

```plaintext
{
  "success": true,
  "code": 1000,
  "message": "SUCCESS",
  "data": [
    {
      "mchId": "S82022091232130000001",
      "mchName": "test",
      "mchNo": "test",
      "country": "INDONESIA",
      "currency": "IDR",
      "balance": "1000000.01",
      "freeze": "10.00",
      "waitingSettleAmount": "10.00",
      "freezeWaitingSettleAmount": "20.00",
      "totalAmount": "1000040.01"
    }
  ]
}
```

# 11\. Optional Parameters Appendix

## Ⅰ Collection Service

### 1 Status parameter

| Field Value | illustrate |
| --- | --- |
| INIT\_ORDER | Order initialization |
| NO\_PAY | Not paid |
| SUCCESS | Payment successful |
| PAY\_CANCEL | Revocation |
| PAY\_ERROR | Payment failed |

## Ⅱ Payment Service

### 1 Status parameter

| Field Value | illustrate |
| --- | --- |
| 0   | Pending |
| 1   | Accepted |
| 2   | Payment successful |
| 4   | Payment failed |
| 5   | Bank payment in progress |

## 2 BankCode parameter

| Bank code | Bank abbreviation | Bank Name |
| --- | --- | --- |
| 116 | ACEH | Bank Aceh Syariah |
| 1160 | ACEH\_UUS | Bank Agris UUS |
| 945 | AGRIS | Bank IBK Indonesia |
| 494 | AGRONIAGA | Bank Agroniaga |
| 466 | ANDARA | Bank Andara |
| 531 | ANGLOMAS | Anglomas International Bank |
| 061 | ANZ | Bank ANZ Indonesia |
| 020 | ARTA\_NIAGA\_KENCANA | Bank Arta Niaga Kencana |
| 037 | ARTHA | Bank Artha Graha Internasional |
| 542 | ARTOS | Bank ARTOS/Bank Jago |
| 129 | BALI | BPD Bali |
| 459 | BISNIS\_INTERNASIONAL | Bank Bisnis Internasional |
| 040 | BANGKOK | Bangkok Bank |
| 558 | BANTEN | BPD Banten |
| 014 | BCA | Bank Central Asia (BCA) |
| 536 | BCA\_SYR | Bank Central Asia (BCA) Syariah |
| 133 | BENGKULU | Bank Bengkulu |
| 110 | BJB | Bank Jawa Barat(BJB) |
| 425 | BJB\_SYR | Bank BJB Syariah |
| 009 | BNI | Bank Negara Indonesia (BNI) |
| 427 | BNI\_SYR | Bank BNI Syariah |
| 069 | BOC | BANK OF CHINA LIMITED |
| 002 | BRI | Bank Rakyat Indonesia (BRI) |
| 422 | BRI\_SYR | Bank BRI Syariah |
| 1450 | BNP\_PARIBAS | Bank BNP Paribas |
| 4510 | BSI | Bank Syariah Indonesia (BSI) |
| 200 | BTN | Bank Tabungan Negara (BTN) |
| 2000 | BTN\_UUS | Bank Tabungan Negara (BTN) UUS |
| 213 | BTPN | Bank BTPN |
| 5470 | BTPN\_SYARIAH | BTPN Syariah |
| 547 | BTPN\_SYR | Bank BTPN Syariah |
| 441 | BUKOPIN | Wokee/Bukopin |
| 521 | BUKOPIN\_SYR | Bank Bukopin Syariah |
| 076 | BUMI\_ARTA | Bank Bumi Arta |
| 054 | CAPITAL | Bank Capital Indonesia |
| 949 | CHINATRUST | CTBC Indonesia |
| 559 | CNB | Centratama Nasional Bank (CNB) |
| 022 | CIMB | Bank CIMB Niaga |
| 0220 | CIMB\_UUS | Bank CIMB Niaga UUS |
| 031 | CITIBANK | Citibank |
| 950 | COMMONWEALTH | Bank Commonwealth |
| 112 | BPD\_DIY | BPD DIY |
| 011 | DANAMON | Bank Danamon |
| 0110 | DANAMON\_UUS | Bank Danamon UUS |
| 046 | DBS | Bank DBS Indonesia |
| 526 | DINAR\_INDONESIA | Bank Dinar Indonesia |
| 111 | DKI | Bank DKI |
| 778 | DKI\_UUS | Bank DKI UUS |
| 562 | FAMA | Bank Fama International |
| 699 | EKA | Bank EKA |
| 161 | GANESHA | Bank Ganesha |
| 484 | HANA | LINE Bank/KEB Hana |
| 567 | HARDA\_INTERNASIONAL | Allo Bank/Bank Harda Internasional |
| 2120 | HIMPUNAN\_SAUDARA | Bank Himpunan Saudara 1906 |
| 041 | HSBC | HSBC |
| 164 | ICBC | Bank ICBC Indonesia |
| 513 | INA\_PERDANA | Bank Ina Perdana |
| 555 | INDEX\_SELINDO | Bank Index Selindo |
| 146 | INDIA | Bank of India Indonesia |
| 115 | JAMBI | Bank Jambi |
| 472 | JASA\_JAKARTA | Bank Jasa Jakarta |
| 113 | JAWA\_TENGAH | Bank Jateng |
| 114 | JATIM | Bank Jatim |
| 095 | JTRUST | Bank JTrust Indonesia |
| 123 | KALIMANTAN\_BARAT | BPD Kalimantan Barat/Kalbar |
| 1230 | KALIMANTAN\_BARAT\_UUS | BPD Kalimantan Barat UUS |
| 122 | KALIMANTAN\_SELATAN | BPD Kalimantan Selatan/Kalsel |
| 1220 | KALIMANTAN\_SELATAN\_UUS | BPD Kalimantan Selatan UUS |
| 125 | KALIMANTAN\_TENGAH | BPD Kalimantan Tengah (Kalteng) |
| 124 | KALIMANTAN\_TIMUR | BPD Kalimantan Timur |
| 1240 | KALIMANTAN\_TIMUR\_UUS | BPD Kalimantan Timur UUS |
| 535 | KESEJAHTERAAN\_EKONOMI | Seabank/Bank Kesejahteraan Ekonomi(BKE) |
| 121 | LAMPUNG | BPD Lampung |
| 131 | MALUKU | Bank Maluku |
| 008 | MANDIRI | Bank Mandiri |
| 564 | MANTAP | Bank MANTAP |
| 548 | MULTI\_ARTA\_SENTOSA | Bank Multi Arta Sentosa(MAS) |
| 157 | MASPION | Bank Maspion Indonesia |
| 097 | MAYAPADA | Bank Mayapada |
| 016 | MAYBANK | Bank Maybank |
| 947 | MAYBANK\_SYR | Bank Maybank Syariah Indonesia |
| 553 | MAYORA | Bank Mayora Indonesia |
| 426 | MEGA | Bank Mega |
| 506 | MEGA\_SYR | Bank Mega Syariah |
| 151 | MESTIKA\_DHARMA | Bank Mestika Dharma |
| 485 | MNC\_INTERNASIONAL | Motion/Bank MNC Internasional |
| 147 | MUAMALAT | Bank Muamalat Indonesia |
| 491 | MITRA\_NIAGA | Bank Mitra Niaga |
| 048 | MIZUHO | Bank Mizuho Indonesia |
| 503 | NATIONALNOBU | Bank National Nobu |
| 128 | NUSA\_TENGGARA\_BARAT | BPD Nusa Tenggara Barat(NTB) |
| 1280 | NUSA\_TENGGARA\_BARAT\_UUS | BPD Nusa Tenggara Barat (NTB) UUS |
| 130 | NUSA\_TENGGARA\_TIMUR | BPD Nusa Tenggara Timur(NTT) |
| 145 | NUSANTARA\_PARAHYANGAN | Bank Nusantara Parahyangan |
| 028 | OCBC | Bank OCBC NISP |
| 0280 | OCBC\_UUS | Bank OCBC NISP UUS |
| 019 | PANIN | Bank Panin |
| 517 | PANIN\_SYR | Panin Dubai Syariah |
| 132 | PAPUA | Bank Papua |
| 013 | PERMATA | Bank Permata |
| 0130 | PERMATA\_UUS | Bank Permata UUS |
| 520 | PRIMA\_MASTER | Bank Prima Master |
| 167 | QNB\_KESAWAN | QNB KESAWAN |
| 1670 | QNB\_INDONESIA | QNB Indonesia |
| 5260 | OKE | Bank Oke Indonesia |
| 089 | RABOBANK | Rabobank International Indonesia |
| 047 | Resona | Bank Resona Perdania |
| 119 | RIAU\_DAN\_KEPRI | BPD Riau Dan Kepri |
| 1190 | RIAU\_DAN\_KEPRI\_UUS | BPD Riau Dan Kepri UUS |
| 523 | SAHABAT\_SAMPOERNA | Bank Sahabat Sampoerna |
| 498 | SBI\_INDONESIA | Bank SBI Indonesia |
| 152 | SHINHAN | Bank Shinhan Indonesia |
| 153 | SINARMAS | Bank Sinarmas |
| 050 | STANDARD\_CHARTERED | Standard Chartered Bank |
| 134 | SULAWESI | Bank Sulteng |
| 135 | SULAWESI\_TENGGARA | Bank Sultra |
| 126 | SULSELBAR | Bank Sulselbar |
| 1260 | SULSELBAR\_UUS | Bank Sulselbar UUS |
| 127 | SULUT | BPD Sulawesi Utara(SulutGo) |
| 118 | SUMATERA\_BARAT | BPD Sumatera Barat |
| 1180 | SUMATERA\_BARAT\_UUS | BPD Sumatera Barat UUS |
| 120 | SUMSEL\_DAN\_BABEL | BPD Sumsel Babel |
| 1200 | SUMSEL\_DAN\_BABEL\_UUS | Bank Sumsel Babel UUS |
| 117 | SUMUT | Bank Sumut |
| 1170 | SUMUT\_UUS | Bank Sumut UUS |
| 1530 | SINARMAS\_UUS | Bank Sinarmas UUS |
| 045 | MITSUI | Bank Sumitomo Mitsui Indonesia |
| 451 | MANDIRI\_SYR | Bank Syariah Mandiri (BSM) |
| 042 | TOKYO | Bank of Tokyo |
| 023 | UOB | TMRW/Bank UOB Indonesia |
| 566 | VICTORIA\_INTERNASIONAL | Bank Victoria International |
| 405 | VICTORIA\_SYR | Bank Victoria Syariah |
| 212 | WOORI | Bank Woori Saudara |
| 490 | YUDHA\_BHAKTI | Neo Commerce/Bank Yudha Bhakti(BNC) |
| 1120 | DAERAH\_ISTIMEWA\_UUS | BPD\_Daerah\_Istimewa\_Yogyakarta\_(DIY) |
| 5590 | CENTRATAMA | Bank Centratama |
| 088 | CCB | CCB Indonesia |
| 067 | DEUTSCHE | Deutsche Bank |
| 032 | JPMORGAN | JPMORGAN CHASE BANK |
| 5640 | MANDIRI\_TASPEN | Bank Mandiri Taspen Pos |
| 501 | RBS | Royal Bank of Scotland (RBS) |
| 10001 | OVO | OVO |
| 10002 | DANA | DANA |
| 10003 | GOPAY | GOPAY |
| 10006 | MULTICOR | Bank MULTICOR |
| 10008 | SHOPEEPAY | SHOPEEPAY |
| 10009 | LINKAJA | LINKAJA |
| 10010 | MUTIARA | Bank MUTIARA |