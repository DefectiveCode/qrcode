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
    uint8_t version;
    uint8_t error_correction;
    uint8_t mask;
    uint8_t size;
} qr_encode_result;

qr_encode_result qr_encode(
    const char *data,
    size_t data_len,
    const qr_encode_options *options,
    uint8_t *modules,
    size_t modules_capacity
);

const char *qr_version(void);
