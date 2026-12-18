package com.example.ev_yemen

import android.content.ActivityNotFoundException
import android.content.Intent
import androidx.core.content.FileProvider
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File

class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "ev_yemen/files")
            .setMethodCallHandler { call, result ->
                if (call.method != "openPdf") {
                    result.notImplemented()
                    return@setMethodCallHandler
                }

                val path = call.argument<String>("path")
                if (path.isNullOrBlank()) {
                    result.error("invalid_path", "مسار ملف PDF غير صالح.", null)
                    return@setMethodCallHandler
                }

                try {
                    val allowedDirectory = File(cacheDir, "branch-documents").canonicalFile
                    val file = File(path).canonicalFile
                    if (!file.path.startsWith(allowedDirectory.path + File.separator) ||
                        !file.isFile
                    ) {
                        result.error("file_unavailable", "ملف PDF غير موجود.", null)
                        return@setMethodCallHandler
                    }

                    val uri = FileProvider.getUriForFile(
                        this,
                        "$packageName.fileprovider",
                        file,
                    )
                    val intent = Intent(Intent.ACTION_VIEW).apply {
                        setDataAndType(uri, "application/pdf")
                        addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                    }
                    startActivity(intent)
                    result.success(null)
                } catch (_: ActivityNotFoundException) {
                    result.error(
                        "pdf_viewer_missing",
                        "لا يوجد تطبيق PDF مثبت على الجهاز.",
                        null,
                    )
                } catch (error: Exception) {
                    result.error(
                        "pdf_open_failed",
                        error.message ?: "تعذر فتح ملف PDF.",
                        null,
                    )
                }
            }
    }
}
