typedef struct {
  int32_t status;
  uint8_t version;
  uint8_t error_correction;
  uint8_t mask;
  uint8_t size;
} qr_encode_result;

typedef struct {
  uint8_t error_correction;
  uint8_t mode;
  uint8_t min_version;
  uint8_t max_version;
  int8_t mask;
  bool boost_error_correction;
  bool kanji;
  uint8_t optimize_for;
  uint32_t eci;
} qr_encode_options;

typedef struct {
  int32_t status;
  uint32_t count;
  uint32_t payload_length;
  uint32_t width;
  uint32_t height;
} qr_decode_result;

typedef struct {
  int32_t x;
  int32_t y;
} qr_point;

typedef struct {
  qr_point corners[4];
  uint32_t text_offset;
  uint32_t text_length;
  uint32_t bytes_offset;
  uint32_t bytes_length;
  int32_t rotation;
  int16_t sequence_index;
  int16_t sequence_size;
  int16_t sequence_id;
  uint8_t version;
  uint8_t error_correction;
  uint8_t mask;
  uint8_t content_type;
  bool has_eci;
  bool inverted;
  bool mirrored;
} qr_decode_symbol;

qr_encode_result qr_encode(const char *data,
                           size_t data_len,
                           const qr_encode_options *options,
                           uint8_t *modules,
                           size_t modules_capacity);

qr_decode_result qr_decode(const char *image,
                           size_t image_len,
                           uint32_t limit,
                           uint8_t max_symbols,
                           qr_decode_symbol *symbols,
                           uint8_t *payload,
                           size_t payload_capacity);

const char *qr_version(void);
