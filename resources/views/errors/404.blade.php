@include('errors.status', ['status' => 404, 'message' => $exception->getMessage() ?: 'Không tìm thấy tài nguyên'])
